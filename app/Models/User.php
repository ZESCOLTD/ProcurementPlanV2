<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use LdapRecord\Laravel\Auth\AuthenticatesWithLdap;
use LdapRecord\Laravel\Auth\LdapAuthenticatable;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements LdapAuthenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles;
//    use \OwenIt\Auditing\Auditable;
    use AuthenticatesWithLdap;

    /** The auth provider's model is the LDAP one, so tell Spatie which guard this user belongs to. */
    protected string $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'man_no',
        'nrc',
        'username',
        'name',

        'dob',
        'sex',

        'mobile_no',
        'email',
        'email_verified_at',
        'password',

        'bu_code',
        'bu_name',
        'cc_code',
        'cc_name',

        'directorate',
        'division',
        'location_code',
        'location',
        'function_section_code',
        'functional_section',
        'station',
        'position',
        'job_code',
        'job_title',
        'grade',


        'group_type',
        'con_st_code',
        'contract_type',
        'con_wef_date',
        'con_wet_date',

        'is_banned',
        'banned_until',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function getFullnameAttribute()
    {
        return $this->name;
    }
}
