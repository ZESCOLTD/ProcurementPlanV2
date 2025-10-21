<?php

namespace App\Observers;

use App\Models\PhrisUserDetails;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserObserver
{
    public function created(User $user): void
    {
        $phris = PhrisUserDetails::where(DB::raw("LOWER(staff_email)"), trim(Str::lower($user->email)))
            ->where('con_st_code', 'ACT')
            ->whereNull("alt_per_no")
            ->first();

        if ($phris) {
            $data = $phris->toArray();
            $data['man_no'] = $phris->con_per_no;
            $data['email'] = $phris->staff_email;

            unset($data['con_per_no'], $data['staff_email']);

            if ($user->username) {

                $userCreated = User::updateOrCreate(
                    [
                        'username' => Auth::getLastAttempted()->username,
                    ],
                    $data
                );

//                $userCreated->assignRole("End User");

            }

        }

    }

    public function updated(User $user): void
    {
        $phris = PhrisUserDetails::query()
            ->select([
                "con_per_no",
                "contract_type",
                "con_st_code",
                "con_wef_date",
                "con_wet_date",
                "name",
                "nrc",
                "group_type",
                "job_title",
                "grade",
                "function_section_code",
                "functional_section",
                "directorate",
                "location_code",
                "location",
//    "region_id": 422.0,
//    "region_code": "igl",
//    "region_name": "innovation, governance and licensing",
//    "pay_point": "managing director",
                "bu_code",
                "bu_name",
                "cc_code",
                "cc_name",
                "staff_email",
                "job_code",
                "dob",
                "sex",
                "mobile_no",
                "station",
            ])
            ->where(DB::raw("LOWER(staff_email)"), trim(Str::lower($user->email)))
            ->where('con_st_code', 'ACT')
            ->whereNull("alt_per_no")
            ->first();

        if ($phris) {
            $data = $phris->toArray();
            $data['man_no'] = $phris->con_per_no;
            $data['email'] = $phris->staff_email;

            unset($data['con_per_no'], $data['staff_email']);

            User::where('man_no',$phris->con_per_no)->update($data);

        }

    }

    public function deleted(User $user): void
    {
    }

    public function restored(User $user): void
    {
    }
}
