#!/usr/bin/env python
"""
Anomaly report for submitted procurement items.

Reads the "All submissions" Excel export of the Procurement Plan System (or a CSV with the same
headings) and writes an Excel report of the rows that deserve a second look. The checks mirror the
"Submission analysis" page of the system, and add an optional machine-learning view.

    python analysis/anomaly_report.py submissions-all.xlsx
    python analysis/anomaly_report.py submissions-all.xlsx -o report.xlsx --z 4 --contamination 0.01

What it checks
    price       unit cost far from the median of the same article (robust z-score, median/MAD)
    amount      budget far above the typical amount of its group (log scale, robust z-score)
    math        quantity x unit cost does not equal the budget amount
    duplicates  identical rows (code, business and cost unit, quantity, amount, description)
    quality     missing amounts, quantities or descriptions; dates that contradict each other
    benford     first-digit distribution of the amounts against Benford's law
    isolation   (needs scikit-learn: pip install scikit-learn) multivariate outliers that look
                unusual only when unit cost, quantity and amount are taken together

The robust z-score is 0.6745 * (x - median) / MAD. Unlike a mean and standard deviation, the median
and MAD are not pulled around by the very outliers being searched for. A score of 3.5 or more is the
usual cut-off. Findings are leads for a person to review, not proof of an error.

Needs: pandas, numpy, openpyxl. scikit-learn is optional.
"""
from __future__ import annotations

import argparse
import sys
from pathlib import Path

import numpy as np
import pandas as pd

# canonical name -> headings it may appear under in the export (compared in lower case)
ALIASES = {
    "type": ["type", "kind"],
    "code": ["code", "article code", "account code", "project code"],
    "article_description": ["article description"],
    "description": ["procurement description"],
    "bu_code": ["business unit code"],
    "bu_name": ["business unit name"],
    "cc_code": ["cost unit code"],
    "cc_name": ["cost unit name"],
    "budget": ["budget amount (zmw)", "budget amount"],
    "quantity": ["quantity"],
    "unit_cost": ["unit cost (zmw)", "unit cost"],
    "plan_year": ["budget year", "annual tag"],
    "group": ["group code"],
    "group_name": ["group description"],
    "advertised": ["tender advertised"],
    "execution": ["contract execution"],
    "completion": ["contract completion"],
    "by": ["uploaded by (staff no.)"],
    "by_name": ["uploaded by (name)"],
    "directorate": ["uploader directorate", "directorate"],
    "uom": ["unit of measure"],
    "id": ["id"],
}

SEVERITY = {"high": 3, "medium": 2, "low": 1}


def load(path: Path) -> pd.DataFrame:
    """Read the export, finding the heading row even if there is a title above it."""
    if path.suffix.lower() in {".csv", ".txt"}:
        raw = pd.read_csv(path, header=None, dtype=object)
    else:
        sheets = pd.read_excel(path, sheet_name=None, header=None, dtype=object)
        raw = sheets.get("Submissions", next(iter(sheets.values())))

    header_row = None
    for i in range(min(15, len(raw))):
        values = {str(v).strip().lower() for v in raw.iloc[i].tolist() if pd.notna(v)}
        if "budget amount (zmw)" in values or "budget amount" in values:
            header_row = i
            break
    if header_row is None:
        sys.exit("Could not find the heading row (a 'Budget amount (ZMW)' column is required).")

    frame = raw.iloc[header_row + 1:].copy()
    frame.columns = [str(c).strip() for c in raw.iloc[header_row].tolist()]
    frame = frame.dropna(how="all").reset_index(drop=True)
    lower = {c.lower(): c for c in frame.columns}

    out = pd.DataFrame(index=frame.index)
    for canonical, names in ALIASES.items():
        for name in names:
            if name in lower:
                out[canonical] = frame[lower[name]]
                break
        else:
            out[canonical] = np.nan

    for column in ("budget", "quantity", "unit_cost"):
        out[column] = pd.to_numeric(out[column], errors="coerce")
    for column in ("advertised", "execution", "completion"):
        out[column] = pd.to_datetime(out[column], errors="coerce", dayfirst=True)
    out["plan_year"] = pd.to_numeric(out["plan_year"], errors="coerce")
    for column in ("code", "bu_code", "cc_code", "group", "description", "uom", "type"):
        out[column] = out[column].astype("string").str.strip()
    out["type"] = out["type"].fillna("Article").str.title()
    out["row"] = out.index + header_row + 2  # the row number in the spreadsheet
    out["description"] = out["article_description"].where(out["type"] == "Article", out["description"]).fillna(out["description"])
    return out


def robust_z(values: pd.Series, groups: pd.Series, min_peers: int):
    """Robust z-score of each value within its group; NaN where the group is too small."""
    median = values.groupby(groups).transform("median")
    mad = (values - median).abs().groupby(groups).transform("median")
    peers = values.groupby(groups).transform("count")
    z = 0.6745 * (values - median) / mad.replace(0, np.nan)
    z = z.where(peers >= min_peers)
    return z, median, mad, peers


def finding(frame: pd.DataFrame, mask, check: str, severity, score, reason, reference="") -> pd.DataFrame:
    keep = ["row", "type", "code", "description", "bu_code", "bu_name", "cc_code", "directorate", "quantity", "unit_cost", "budget", "by", "by_name"]
    out = frame.loc[mask, keep].copy()
    out.insert(0, "check", check)
    out["severity"] = severity[mask] if isinstance(severity, pd.Series) else severity
    out["score"] = score[mask].round(2) if isinstance(score, pd.Series) else score
    out["why"] = reason[mask] if isinstance(reason, pd.Series) else reason
    out["reference"] = reference[mask] if isinstance(reference, pd.Series) else reference
    return out


def money(series: pd.Series) -> pd.Series:
    return series.map(lambda v: f"{v:,.2f}" if pd.notna(v) else "")


def check_price(df: pd.DataFrame, z_cut: float) -> pd.DataFrame:
    valid = (df["type"] == "Article") & (df["unit_cost"] > 0)
    cost = df["unit_cost"].where(valid)
    groups = (df["code"].fillna("") + "|" + df["uom"].fillna("-").str.upper()).where(valid)
    z, median, mad, peers = robust_z(cost, groups, 5)
    factor = np.maximum(cost / median, median / cost)
    mask = (median > 0) & (((z.abs() >= z_cut) & (factor >= 2)) | ((mad == 0) & (peers >= 5) & (factor >= 3)))
    severity = pd.Series(np.where(factor >= 10, "high", np.where(factor >= 3, "medium", "low")), index=df.index)
    reason = (
        "Unit cost ZMW " + money(cost) + " is " + factor.round(1).astype(str) + " times "
        + pd.Series(np.where(cost >= median, "higher", "lower"), index=df.index) + " than the typical ZMW "
        + money(median) + " of " + peers.fillna(0).astype(int).astype(str) + " rows of this article."
    )
    return finding(df, mask.fillna(False), "price", severity, factor, reason, "Typical unit cost ZMW " + money(median))


def check_amount(df: pd.DataFrame, z_cut: float) -> pd.DataFrame:
    valid = df["budget"] > 0
    value = np.log10(df["budget"].where(valid))
    groups = pd.Series(np.where(df["type"] == "Article", "article|" + df["group"].fillna(""), df["type"]), index=df.index).where(valid)
    z, median, mad, peers = robust_z(value, groups, 8)
    ratio = 10 ** (value - median)
    mask = ((z >= z_cut) & (ratio >= 5)) | ((mad == 0) & (peers >= 8) & (ratio >= 10))
    severity = pd.Series(np.where((ratio >= 100) | (z >= 7), "high", np.where(z >= 5, "medium", "low")), index=df.index)
    typical = 10 ** median
    reason = "Amount ZMW " + money(df["budget"]) + " is " + ratio.round(1).astype(str) + " times the typical ZMW " + money(typical) + " of its group (" + peers.fillna(0).astype(int).astype(str) + " rows)."
    return finding(df, mask.fillna(False), "amount", severity, ratio, reason, "Typical amount ZMW " + money(typical))


def check_math(df: pd.DataFrame) -> pd.DataFrame:
    valid = (df["quantity"] > 0) & (df["unit_cost"] > 0) & (df["budget"] > 0)
    expected = (df["quantity"] * df["unit_cost"]).where(valid)
    larger = np.maximum(expected, df["budget"])
    difference = (expected - df["budget"]).abs()
    mask = valid & (difference > np.maximum(1, 0.01 * larger))
    relative = difference / larger
    severity = pd.Series(np.where(relative >= 0.5, "high", np.where(relative >= 0.1, "medium", "low")), index=df.index)
    reason = (
        "Quantity " + df["quantity"].map(lambda v: f"{v:,.2f}".rstrip("0").rstrip(".")) + " x unit cost ZMW " + money(df["unit_cost"])
        + " = ZMW " + money(expected) + ", but the budget is ZMW " + money(df["budget"]) + " (" + (relative * 100).round(1).astype(str) + "% apart)."
    )
    return finding(df, mask.fillna(False), "math", severity, relative * 100, reason, "Quantity x unit cost = ZMW " + money(expected))


def check_duplicates(df: pd.DataFrame) -> pd.DataFrame:
    key = [df["type"], df["code"], df["bu_code"], df["cc_code"], df["quantity"], df["budget"].round(2), df["description"].str.lower(), df["plan_year"]]
    keyed = pd.concat(key, axis=1)
    keyed.columns = [f"k{i}" for i in range(len(key))]
    copies = keyed.groupby(list(keyed.columns), dropna=False)[keyed.columns[0]].transform("size")
    number = keyed.groupby(list(keyed.columns), dropna=False).cumcount() + 1
    mask = copies > 1
    severity = pd.Series(np.where(copies >= 3, "high", "medium"), index=df.index)
    reason = "Copy " + number.astype(str) + " of " + copies.astype(str) + " identical rows."
    return finding(df, mask, "duplicates", severity, copies.astype(float), reason, copies.astype(str) + " identical rows")


def check_quality(df: pd.DataFrame) -> pd.DataFrame:
    issues = pd.DataFrame(index=df.index)
    issues["budget amount is missing or not positive"] = ~(df["budget"] > 0)
    issues["quantity is missing or not positive"] = ~(df["quantity"] > 0)
    issues["unit cost is missing"] = (df["type"] == "Article") & ~(df["unit_cost"] > 0)
    issues["business unit or cost unit is missing"] = df["bu_code"].isna() | df["cc_code"].isna()
    issues["contract execution is before the tender is advertised"] = df["execution"] < df["advertised"]
    issues["contract completion is before execution"] = df["completion"] < df["execution"]
    for column, label in (("advertised", "tender"), ("execution", "execution"), ("completion", "completion")):
        year = df[column].dt.year
        issues[f"{label} date is far from the plan year"] = year.notna() & df["plan_year"].notna() & ((year < df["plan_year"] - 2) | (year > df["plan_year"] + 10))
    issues["procurement description is empty"] = df["description"].isna() | (df["description"].fillna("") == "")

    count = issues.sum(axis=1)
    high = issues.iloc[:, :2].any(axis=1)
    medium = issues.iloc[:, 2:6].any(axis=1)
    severity = pd.Series(np.where(high, "high", np.where(medium, "medium", "low")), index=df.index)
    reason = issues.apply(lambda r: "; ".join(r.index[r.values]).capitalize() + ".", axis=1)
    return finding(df, count > 0, "quality", severity, count.astype(float), reason, count.astype(str) + " issue(s)")


def benford(df: pd.DataFrame) -> pd.DataFrame:
    amounts = df["budget"][df["budget"] >= 1]
    first = (amounts / 10 ** np.floor(np.log10(amounts))).astype(int).clip(1, 9)
    observed = first.value_counts().reindex(range(1, 10), fill_value=0)
    n = observed.sum()
    expected = pd.Series({d: np.log10(1 + 1 / d) for d in range(1, 10)})
    table = pd.DataFrame({"digit": range(1, 10), "rows": observed.values, "actual %": (observed / max(n, 1) * 100).round(1).values, "expected %": (expected * 100).round(1).values})
    mad = float((observed / max(n, 1) - expected).abs().mean())
    table.attrs["mad"] = mad
    table.attrs["verdict"] = (
        "close conformity" if mad < 0.006 else "acceptable conformity" if mad < 0.012 else "marginal conformity" if mad < 0.015 else "nonconformity"
    ) if n >= 200 else "too few rows"
    return table


def check_isolation(df: pd.DataFrame, contamination: float):
    """Multivariate outliers. Returns (findings, message)."""
    try:
        from sklearn.ensemble import IsolationForest
    except ImportError:
        return None, "scikit-learn is not installed (pip install scikit-learn): isolation-forest check skipped."

    valid = (df["budget"] > 0) & (df["unit_cost"] > 0) & (df["quantity"] > 0) & (df["type"] == "Article")
    work = df[valid]
    if len(work) < 100:
        return None, "Too few complete article rows for the isolation-forest check."

    features = pd.DataFrame({
        "log_budget": np.log10(work["budget"]),
        "log_cost": np.log10(work["unit_cost"]),
        "log_qty": np.log10(work["quantity"]),
        "log_gap": np.log10(work["budget"] / (work["quantity"] * work["unit_cost"])),
    })
    # unit cost relative to the article's own median is what matters, not the absolute level
    features["rel_cost"] = features["log_cost"] - features["log_cost"].groupby(work["code"]).transform("median")
    model = IsolationForest(n_estimators=300, contamination=contamination, random_state=7).fit(features)
    score = -model.score_samples(features)  # higher = more unusual
    flagged = pd.Series(model.predict(features) == -1, index=work.index)

    reason = pd.Series("Unusual combination of amount, quantity and unit cost (isolation forest).", index=df.index)
    result = finding(df, flagged.reindex(df.index, fill_value=False), "isolation", "medium",
                     pd.Series(score, index=work.index).reindex(df.index), reason, "")
    return result.sort_values("score", ascending=False), f"isolation-forest flagged {len(result)} of {len(work)} article rows."


def business_units(df: pd.DataFrame, z_cut: float) -> pd.DataFrame:
    grouped = df.groupby("bu_code").agg(name=("bu_name", "first"), items=("row", "size"), budget=("budget", "sum"), largest=("budget", "max")).reset_index()
    logs = np.log10(grouped["budget"].where(grouped["budget"] > 0))
    median = logs.median()
    mad = (logs - median).abs().median()
    grouped["z (total)"] = (0.6745 * (logs - median) / mad).round(2) if mad else np.nan
    grouped["largest item %"] = (grouped["largest"] / grouped["budget"] * 100).round(1)
    grouped["flag"] = np.where(grouped["z (total)"] >= z_cut, "Total far above other units", np.where((grouped["items"] >= 3) & (grouped["largest item %"] >= 80), "One item dominates", ""))
    return grouped.sort_values("budget", ascending=False)


def main() -> int:
    parser = argparse.ArgumentParser(description="Anomaly report for submitted procurement items.")
    parser.add_argument("input", type=Path, help="the 'All submissions' export (.xlsx) or a .csv with the same headings")
    parser.add_argument("-o", "--output", type=Path, help="report file (default: <input>-anomalies.xlsx)")
    parser.add_argument("--z", type=float, default=3.5, help="robust z-score cut-off (default 3.5)")
    parser.add_argument("--contamination", type=float, default=0.01, help="share of rows the isolation forest may flag (default 0.01)")
    args = parser.parse_args()

    if not args.input.exists():
        sys.exit(f"File not found: {args.input}")

    df = load(args.input)
    print(f"Read {len(df):,} rows, total budget ZMW {df['budget'].sum():,.0f}")

    results = {
        "Unit-cost outliers": check_price(df, args.z),
        "Large amounts": check_amount(df, args.z),
        "Calculation mismatches": check_math(df),
        "Possible duplicates": check_duplicates(df),
        "Data quality": check_quality(df),
    }
    isolation, message = check_isolation(df, args.contamination)
    print(message)
    if isolation is not None:
        results["Isolation forest"] = isolation

    order = {"high": 0, "medium": 1, "low": 2}
    for name, table in results.items():
        table["_s"] = table["severity"].map(order)
        results[name] = table.sort_values(["_s", "score"], ascending=[True, False]).drop(columns="_s")

    benford_table = benford(df)
    units = business_units(df, args.z)
    everything = pd.concat(results.values(), ignore_index=True)
    flagged_rows = everything["row"].nunique()

    summary = pd.DataFrame(
        [("Rows analysed", len(df)), ("Total budget (ZMW)", round(df["budget"].sum(), 2)), ("Rows flagged", flagged_rows), ("High-severity findings", int((everything["severity"] == "high").sum()))]
        + [(name, len(table)) for name, table in results.items()]
        + [("Benford MAD", round(benford_table.attrs["mad"], 4)), ("Benford verdict", benford_table.attrs["verdict"]), ("Note", "Findings are leads for review, not proof of an error.")],
        columns=["Measure", "Value"],
    )

    output = args.output or args.input.with_name(args.input.stem + "-anomalies.xlsx")
    with pd.ExcelWriter(output, engine="openpyxl") as writer:
        summary.to_excel(writer, "Summary", index=False)
        for name, table in results.items():
            table.to_excel(writer, name[:31], index=False)
        benford_table.to_excel(writer, "Benford", index=False)
        units.to_excel(writer, "Business units", index=False)
        for sheet in writer.book.worksheets:
            sheet.freeze_panes = "A2"
            for column in sheet.columns:
                width = max(len(str(cell.value)) if cell.value is not None else 0 for cell in column[:200])
                sheet.column_dimensions[column[0].column_letter].width = min(max(10, width + 2), 70)

    for name, table in results.items():
        print(f"  {name:<24}{len(table):>7,}  (high: {(table['severity'] == 'high').sum():,})")
    print(f"Benford: MAD {benford_table.attrs['mad']:.4f} ({benford_table.attrs['verdict']})")
    print(f"Report written to {output}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
