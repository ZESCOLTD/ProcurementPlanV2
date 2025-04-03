<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class BudgetCheck
{

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
            if ( session()->has('current_budget')) {
                if (  (session()->get('current_budget') ) == 0 ){

                }else {

                }
                return $next($request);
            } else {
                return Redirect::route('budget.index')
                    ->with('message', 'Please Select a Budget before proceeding.');
        }

    }
}
