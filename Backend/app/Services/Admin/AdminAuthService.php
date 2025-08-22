<?php

namespace App\Services\Admin;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Helpers\ResponseHelper;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Notifications\AdminPasswordResetNotification;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\Admin\AdminResource;
use App\Models\DeviceToken;
use Exception;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class AdminAuthService
{
    public function login(array $credentials)
    {
        $user = User::where('user_name', $credentials['user_name'])->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw new AuthenticationException(__('messages.invalid_credentials'));
        }
       
        $tokenResult = $user->createToken('AdminToken');
        $accessToken = $tokenResult->accessToken;
        $user->updateLastLogin();

       return [$user , $accessToken];
    }

    public function logout(User $user ,Request $request): JsonResponse
    {
        try {
            // Revoke only admin tokens, not all tokens
            $user->tokens()->where('name', 'AdminToken')->delete();
            $user->deviceTokens()
            ->where('device_id', $request->header('X-Device-ID'))->delete();

            return ResponseHelper::success(__('messages.logout_success'));
        } catch (Exception $e) {
            Log::error('Admin logout error: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.logout_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
   
    public function changePassword(User $user, string $currentPassword, string $newPassword): JsonResponse
    {
        // Verify current password
        if (!Hash::check($currentPassword, $user->password)) {
            return ResponseHelper::error(__('messages.current_password_incorrect'));
        }
        
        try {
            // Update password
            $user->password = Hash::make($newPassword);
            $user->save();
            
            // Revoke all tokens except the current one
            if (auth()->check()) {
                $currentTokenId = auth()->user()->token()->id;
                $user->tokens()->where('id', '!=', $currentTokenId)->delete();
            }
            
            return ResponseHelper::success(__('messages.password_changed'));
        } catch (Exception $e) {
            Log::error('Admin password change error: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                __('messages.password_change_error'),
                config('app.debug') ? ['debug' => $e->getMessage()] : null
            );
        }
    }
    
    public function forgetPassword(array $data): void
    {
        $status = Password::broker('users')->sendResetLink(
            ['email' => $data['email']]
        );

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => [trans($status)],
            ]);
        }
    }
    
    public function resetPassword(array $data): void
    {
        $status = Password::broker('users')->reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'token' => $data['token'],
            ],    
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();
                event(new PasswordReset($user));
            }
        );
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }
    }

    public function createAdmin($admin , $data)
    {
        if($admin->is_super_admin == false) 
            throw new ModelNotFoundException(__('messages.not_authenticated'));
        return DB::transaction(function() use ($data)
        {
            $data['is_active'] = true;
            $data['is_super_admin'] = false;
            return User::create($data);
        });
    }

    public function updateAdmin($admin ,int $adminId, array $data): User
    {
        if($admin->is_super_admin == false)
            throw new ModelNotFoundException(__('messages.not_authenticated'));

        $admin = User::find($adminId);

        if(!$admin)
            throw new ModelNotFoundException(__('messages.admin_not_found'));

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']); 
        }

        $admin->update($data);

        return $admin;
    }

    public function deleteAdmin($admin ,int $adminId): void
    {
        if($admin->is_super_admin == false)
            throw new ModelNotFoundException(__('messages.not_authenticated')); 
        $admin = User::where('is_super_admin', false)->find($adminId);
        if(!$admin)
            throw new ModelNotFoundException(__('messages.admin_not_found'));
        $admin->delete();
    }
    
    public function getAllAdmins()
    {
        return User::paginate(5);
    }    

    public function getProfile($admin)
    {
        return new AdminResource($admin);
    }

    public function updateProfile($admin, array $data)
    {
        $admin->fill($data);
        $admin->save();
        return new \App\Http\Resources\Admin\AdminResource($admin);
    }
    
    public function save(User $user, string $token, string $platform , string $device_id): DeviceToken
    {
        return $user->deviceTokens()->updateOrCreate(['device_id' => $device_id], 
            [
                'token' => $token,
                'platform' => $platform,
                'device_id' => $device_id
            ]
        );
    }
}