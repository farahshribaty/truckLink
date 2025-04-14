<?php

namespace App\Services\Factory;

use App\Models\Factory;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Models\FactoryAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Exception;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Http\UploadedFile;
use App\Helpers\ResponseHelper;

class FactoryAuthService
{
    /**
     * Get message based on language.
     *
     * @param string $lang Language code (ar/en)
     * @param string $arMessage Arabic message
     * @param string $enMessage English message
     * @return string
     */
    private function getMessage(string $lang, string $arMessage, string $enMessage): string
    {
        return $lang === 'ar' ? $arMessage : $enMessage;
    }

    /**
     * Register a new factory account with its admin user.
     *
     * @param array $userData User data
     * @param array $factoryData Factory data
     * @param array|null $addressData Factory address data
     * @param UploadedFile|null $commercialRecord Commercial record document
     * @param string $lang Language code (ar/en)
     * @return array
     * @throws \Exception
     */
    public function register(array $userData, array $factoryData, ?array $addressData = null, ?UploadedFile $commercialRecord = null, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Check if username already exists
            if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                throw ValidationException::withMessages([
                    'user_name' => [
                        $this->getMessage($lang, 
                            'اسم المستخدم مستخدم بالفعل.', 
                            'Username is already taken.'
                        )
                    ],
                ]);
            }
            
            // Check if email already exists
            if (FactoryUser::where('email', $userData['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => [
                        $this->getMessage($lang, 
                            'البريد الإلكتروني مستخدم بالفعل.', 
                            'Email is already in use.'
                        )
                    ],
                ]);
            }
            
            // Check if phone already exists
            if (FactoryUser::where('phone', $userData['phone'])->exists()) {
                throw ValidationException::withMessages([
                    'phone' => [
                        $this->getMessage($lang, 
                            'رقم الهاتف مستخدم بالفعل.', 
                            'Phone number is already in use.'
                        )
                    ],
                ]);
            }
            
            // Hash password
            $userData['password'] = Hash::make($userData['password']);
            
            // Set required fields
            $userData['is_admin'] = true;
            $userData['is_active'] = true;
            $userData['is_factory'] = true;
            $userData['is_verified'] = false;
            
            // Set location if not provided (using factory address or default value)
            if (!isset($userData['location'])) {
                $userData['location'] = $addressData ? $addressData['address'] : 'Unknown';
            }
            
            // Ensure all required fields are present
            $requiredFields = ['first_name', 'last_name', 'phone', 'location', 'user_name', 'email', 'password'];
            foreach ($requiredFields as $field) {
                if (!isset($userData[$field])) {
                    throw ValidationException::withMessages([
                        $field => [
                            $this->getMessage($lang, 
                                "حقل {$field} مطلوب.", 
                                "The {$field} field is required."
                            )
                        ],
                    ]);
                }
            }
            
            // Create the factory user
            $user = FactoryUser::create($userData);
            
            // Set registration date for factory
            $factoryData['user_id'] = $user->id;
            $factoryData['registration_date'] = now();
            $factoryData['active_status'] = false; // Factory starts as inactive until verified
            
            // Create the associated factory
            $factory = Factory::create($factoryData);
            
            // Add factory address if provided
            if ($addressData) {
                $addressData['factory_id'] = $factory->id;
                $addressData['is_main'] = true; // First address is main by default
                FactoryAddress::create($addressData);
            }
            
            // Upload commercial record document if provided
            if ($commercialRecord) {
                $this->uploadCommercialRecord($user->id, $commercialRecord);
            }
            
            // Generate verification token
            $verificationToken = $this->generateVerificationToken($user);
            
            // Create token
            $token = $user->createToken('FactoryUserToken')->accessToken;
            
            DB::commit();
            
            $message = $this->getMessage($lang, 
                'تم تسجيل المصنع بنجاح. يرجى تفعيل الحساب عن طريق إضافة المستندات المطلوبة.', 
                'Factory registered successfully. Please activate your account by adding the required documents.'
            );
            
            return [
                'user' => $user,
                'factory' => $factory,
                'token' => $token,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Login a factory user.
     *
     * @param string $username Username or email
     * @param string $password Password
     * @param string $lang Language code (ar/en)
     * @return array
     * @throws ValidationException
     */
    public function login(string $username, string $password, string $lang = 'en'): array
    {
        // Find the user by username or email
        $user = FactoryUser::where('user_name', $username)
            ->orWhere('email', $username)
            ->first();
        
        // Check if user exists and password is correct
        if (!$user || !Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'credentials' => [
                    $this->getMessage($lang,
                        'بيانات الاعتماد المقدمة غير صحيحة.',
                        'The provided credentials are incorrect.'
                    )
                ],
            ]);
        }
        
        // Check if user is active
        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'user' => [
                    $this->getMessage($lang,
                        'الحساب غير نشط. يرجى التواصل مع الإدارة.',
                        'Account is inactive. Please contact admin.'
                    )
                ],
            ]);
        }
        
        // Check if user is blocked
        if ($user->is_blocked === 'true') {
            $blockReason = $user->block_reason ?? $this->getMessage($lang, 'حسابك محظور.', 'Your account is blocked.');
            throw ValidationException::withMessages([
                'user' => [
                    $blockReason . ' ' . $this->getMessage($lang,
                        'يرجى التواصل مع الإدارة.',
                        'Please contact admin.'
                    )
                ],
            ]);
        }
        
        // Revoke previous tokens if using Passport
        $user->tokens()->delete();
        
        // Create token
        $token = $user->createToken('FactoryUserToken')->accessToken;
        
        // Get the factory
        $factory = null;
        $addresses = null;
        
        if ($user->is_admin) {
            $factory = $user->factory;
            if ($factory) {
                $factory->load('addresses');
                $addresses = $factory->addresses;
            }
        } else {
            $factory = $user->employeeOf;
            if ($factory) {
                $factory->load('addresses');
                $addresses = $factory->addresses;
            }
        }
        
        return [
            'user' => $user,
            'factory' => $factory,
            'addresses' => $addresses,
            'token' => $token,
        ];
    }
    
    /**
     * Logout the current user.
     *
     * @param FactoryUser $user
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function logout(FactoryUser $user, string $lang = 'en'): array
    {
        // Revoke all tokens
        $user->tokens()->delete();
        
        $message = $this->getMessage($lang,
            'تم تسجيل الخروج بنجاح.',
            'Logged out successfully.'
        );
        
        return [
            'message' => $message
        ];
    }
    
    /**
     * Upload commercial record document for verification.
     *
     * @param int $userId
     * @param UploadedFile $file
     * @param string $lang Language code (ar/en)
     * @return FactoryFile
     */
    public function uploadCommercialRecord(int $userId, UploadedFile $file, string $lang = 'en'): FactoryFile
    {
        // Validate file
        if (!in_array($file->getClientOriginalExtension(), ['jpg', 'jpeg', 'png', 'pdf'])) {
            throw ValidationException::withMessages([
                'commercial_record' => [
                    $this->getMessage($lang,
                        'يجب أن يكون الملف بصيغة jpg أو jpeg أو png أو pdf.',
                        'The file must be a jpg, jpeg, png, or pdf file.'
                    )
                ],
            ]);
        }
        
        // Store file
        $path = $file->store('factory_files/' . $userId . '/commercial_records', 'public');
        
        // Create file record
        return FactoryFile::create([
            'factory_user_id' => $userId,
            'file_type' => 'commercial_record',
            'file_path' => $path,
            'uploaded_at' => now(),
        ]);
    }
    
    /**
     * Generate verification token for user.
     *
     * @param FactoryUser $user
     * @return string
     */
    protected function generateVerificationToken(FactoryUser $user): string
    {
        $token = Str::random(64);
        
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => $token,
                'created_at' => now()
            ]
        );
        
        return $token;
    }
    
    /**
     * Send reset code to user's phone.
     *
     * @param FactoryUser $user
     * @return string Reset code
     */
    protected function sendResetCodeToPhone(FactoryUser $user): string
    {
        // Generate a random 6-digit code
        $code = (string) random_int(100000, 999999);
        
        // Store code in database with expiration
        DB::table('verification_codes')->updateOrInsert(
            ['user_id' => $user->id, 'type' => 'password_reset'],
            [
                'code' => Hash::make($code),
                'expires_at' => now()->addMinutes(15),
                'created_at' => now()
            ]
        );
        
        // Send SMS logic - implement using SMS service
        // SMSService::send($user->phone, "Your verification code is: {$code}");
        
        return $code;
    }
    
    /**
     * Verify reset code.
     *
     * @param FactoryUser $user
     * @param string $code
     * @param string $lang Language code (ar/en)
     * @return bool
     * @throws ValidationException
     */
    protected function verifyResetCode(FactoryUser $user, string $code, string $lang = 'en'): bool
    {
        // Get code record
        $codeRecord = DB::table('verification_codes')
            ->where('user_id', $user->id)
            ->where('type', 'password_reset')
            ->first();
        
        // Check if code exists and not expired
        if (!$codeRecord || now()->isAfter(Carbon::parse($codeRecord->expires_at))) {
            throw ValidationException::withMessages([
                'verification_code' => [
                    $this->getMessage($lang,
                        'الرمز غير صالح أو منتهي الصلاحية.',
                        'The code is invalid or has expired.'
                    )
                ],
            ]);
        }
        
        // Verify code
        if (!Hash::check($code, $codeRecord->code)) {
            throw ValidationException::withMessages([
                'verification_code' => [
                    $this->getMessage($lang,
                        'الرمز غير صحيح.',
                        'The code is incorrect.'
                    )
                ],
            ]);
        }
        
        // Delete used code
        DB::table('verification_codes')
            ->where('user_id', $user->id)
            ->where('type', 'password_reset')
            ->delete();
        
        return true;
    }
    
    /**
     * Request password reset for user.
     *
     * @param array $credentials
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function forgotPassword(array $credentials, string $lang = 'en'): array
    {
        $user = FactoryUser::where('email', $credentials['email'])
            ->where('user_name', $credentials['user_name'])
            ->first();
            
        if (!$user) {
            throw ValidationException::withMessages([
                'credentials' => [
                    $this->getMessage($lang,
                        'لا يمكننا العثور على مستخدم بهذه البيانات.',
                        'We cannot find a user with these credentials.'
                    )
                ],
            ]);
        }
        
        // Generate and send reset code to user's phone
        $this->sendResetCodeToPhone($user);
        
        $message = $this->getMessage($lang,
            'تم إرسال رمز إعادة التعيين إلى رقم الهاتف المسجل.',
            'Reset code has been sent to your registered phone number.'
        );
        
        return [
            'message' => $message,
            'email' => $user->email
        ];
    }
    
    /**
     * Reset user password.
     *
     * @param array $data
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function resetPassword(array $data, string $lang = 'en'): array
    {
        $user = FactoryUser::where('email', $data['email'])->first();
        
        if (!$user) {
            throw ValidationException::withMessages([
                'email' => [
                    $this->getMessage($lang,
                        'البريد الإلكتروني غير صحيح.',
                        'The email is invalid.'
                    )
                ],
            ]);
        }
        
        // Verify code
        $this->verifyResetCode($user, $data['verification_code'], $lang);
        
        // Update password
        $user->password = Hash::make($data['new_password']);
        $user->save();
        
        // Delete all tokens
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->tokens()->delete();
        
        $message = $this->getMessage($lang,
            'تم تغيير كلمة المرور بنجاح. يمكنك الآن تسجيل الدخول باستخدام كلمة المرور الجديدة.',
            'Password changed successfully. You can now login with your new password.'
        );
        
        return [
            'message' => $message,
        ];
    }
    
    /**
     * Change user password.
     *
     * @param FactoryUser $user
     * @param array $data
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function changePassword(FactoryUser $user, array $data, string $lang = 'en'): array
    {
        // Verify old password
        if (!Hash::check($data['old_password'], $user->password)) {
            throw ValidationException::withMessages([
                'old_password' => [
                    $this->getMessage($lang,
                        'كلمة المرور الحالية غير صحيحة.',
                        'Current password is incorrect.'
                    )
                ],
            ]);
        }
        
        // Update password
        $user->password = Hash::make($data['new_password']);
        $user->save();
        
        $message = $this->getMessage($lang,
            'تم تغيير كلمة المرور بنجاح.',
            'Password changed successfully.'
        );
        
        return [
            'message' => $message,
        ];
    }
    
    /**
     * Update user profile.
     *
     * @param FactoryUser $user
     * @param array $userData
     * @param array|null $factoryData
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function updateProfile(FactoryUser $user, array $userData, ?array $factoryData = null, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Check username uniqueness if changed
            if (isset($userData['user_name']) && $userData['user_name'] !== $user->user_name) {
                if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                    throw ValidationException::withMessages([
                        'user_name' => [
                            $this->getMessage($lang,
                                'اسم المستخدم مستخدم بالفعل.',
                                'Username is already taken.'
                            )
                        ],
                    ]);
                }
            }
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $user->email) {
                if (FactoryUser::where('email', $userData['email'])->exists()) {
                    throw ValidationException::withMessages([
                        'email' => [
                            $this->getMessage($lang,
                                'البريد الإلكتروني مستخدم بالفعل.',
                                'Email is already in use.'
                            )
                        ],
                    ]);
                }
            }
            
            // Check phone uniqueness if changed
            if (isset($userData['phone']) && $userData['phone'] !== $user->phone) {
                if (FactoryUser::where('phone', $userData['phone'])->exists()) {
                    throw ValidationException::withMessages([
                        'phone' => [
                            $this->getMessage($lang,
                                'رقم الهاتف مستخدم بالفعل.',
                                'Phone number is already in use.'
                            )
                        ],
                    ]);
                }
            }
            
            // Update user
            $user->update($userData);
            
            // Update factory if data provided and user has a factory
            if ($factoryData && $user->is_admin && $user->factory) {
                $user->factory->update($factoryData);
            }
            
            DB::commit();
            
            // Reload user with factory
            $user->load('factory');
            
            $message = $this->getMessage($lang,
                'تم تحديث الملف الشخصي بنجاح.',
                'Profile updated successfully.'
            );
            
            return [
                'user' => $user,
                'factory' => $user->factory,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Delete user account.
     *
     * @param FactoryUser $user
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function deleteAccount(FactoryUser $user, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Check if user is a factory admin
            if ($user->is_admin && $user->factory) {
                // Get factory ID for reference
                $factoryId = $user->factory->id;
                $factoryName = $user->factory->factory_name;
                
                // Get shipment requests
                $hasActiveShipments = $user->factory->hasActiveShipments();
                
                if ($hasActiveShipments) {
                    $errorMessage = $this->getMessage($lang,
                        'لا يمكن حذف الحساب بينما توجد شحنات نشطة.',
                        'Cannot delete account while there are active shipments.'
                    );
                    throw new Exception($errorMessage);
                }
                
                // Save factory data for historical references if needed
                
                // Delete factory (cascade delete will handle related records)
                $user->factory->delete();
            } else {
                // Just delete the user
                $user->delete();
            }
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم حذف الحساب بنجاح.',
                'Account deleted successfully.'
            );
            
            return [
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Add a new address for a factory.
     *
     * @param Factory $factory
     * @param array $addressData
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function addFactoryAddress(Factory $factory, array $addressData, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            $addressData['factory_id'] = $factory->id;
            
            // Check if this is marked as main address
            if (isset($addressData['is_main']) && $addressData['is_main']) {
                // Set all other addresses as non-main
                FactoryAddress::where('factory_id', $factory->id)
                    ->update(['is_main' => false]);
            }
            
            // If this is the first address, make it main by default
            if (!$factory->addresses()->exists()) {
                $addressData['is_main'] = true;
            }
            
            $address = FactoryAddress::create($addressData);
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم إضافة العنوان بنجاح.',
                'Address added successfully.'
            );
            
            return [
                'address' => $address,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Update a factory address.
     *
     * @param Factory $factory
     * @param int $addressId
     * @param array $addressData
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function updateFactoryAddress(Factory $factory, int $addressId, array $addressData, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            $address = FactoryAddress::where('id', $addressId)
                ->where('factory_id', $factory->id)
                ->firstOrFail();
            
            // Check if this is being set as main address
            if (isset($addressData['is_main']) && $addressData['is_main'] && !$address->is_main) {
                // Set all other addresses as non-main
                FactoryAddress::where('factory_id', $factory->id)
                    ->where('id', '!=', $addressId)
                    ->update(['is_main' => false]);
            }
            
            $address->update($addressData);
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم تحديث العنوان بنجاح.',
                'Address updated successfully.'
            );
            
            return [
                'address' => $address,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Delete a factory address.
     *
     * @param Factory $factory
     * @param int $addressId
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function deleteFactoryAddress(Factory $factory, int $addressId, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            $address = FactoryAddress::where('id', $addressId)
                ->where('factory_id', $factory->id)
                ->firstOrFail();
            
            // Check if this is the main address
            $wasMain = $address->is_main;
            
            // Delete the address
            $address->delete();
            
            // If deleted address was main and there are other addresses, make the first one main
            if ($wasMain) {
                $newMainAddress = $factory->addresses()->first();
                if ($newMainAddress) {
                    $newMainAddress->is_main = true;
                    $newMainAddress->save();
                }
            }
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم حذف العنوان بنجاح.',
                'Address deleted successfully.'
            );
            
            return [
                'message' => $message,
                'new_main_address_id' => $wasMain && isset($newMainAddress) ? $newMainAddress->id : null,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Register a new employee for a factory.
     *
     * @param FactoryUser $admin Admin user creating the employee
     * @param array $userData Employee data
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function registerEmployee(FactoryUser $admin, array $userData, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                throw ValidationException::withMessages([
                    'user' => [
                        $this->getMessage($lang,
                            'ليس لديك صلاحية لإنشاء موظفين.',
                            'You do not have permission to create employees.'
                        )
                    ],
                ]);
            }
            
            // Check if factory is active
            if (!$admin->factory->active_status) {
                throw ValidationException::withMessages([
                    'factory' => [
                        $this->getMessage($lang,
                            'المصنع غير مفعل. يرجى تفعيل المصنع أولاً.',
                            'Factory is not active. Please activate the factory first.'
                        )
                    ],
                ]);
            }
            
            // Check if username already exists
            if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                throw ValidationException::withMessages([
                    'user_name' => [
                        $this->getMessage($lang,
                            'اسم المستخدم مستخدم بالفعل.',
                            'Username is already taken.'
                        )
                    ],
                ]);
            }
            
            // Check if email already exists (if provided)
            if (isset($userData['email']) && FactoryUser::where('email', $userData['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => [
                        $this->getMessage($lang,
                            'البريد الإلكتروني مستخدم بالفعل.',
                            'Email is already in use.'
                        )
                    ],
                ]);
            }
            
            // Check if phone already exists (if provided)
            if (isset($userData['phone']) && FactoryUser::where('phone', $userData['phone'])->exists()) {
                throw ValidationException::withMessages([
                    'phone' => [
                        $this->getMessage($lang,
                            'رقم الهاتف مستخدم بالفعل.',
                            'Phone number is already in use.'
                        )
                    ],
                ]);
            }
            
            // Hash password
            $userData['password'] = Hash::make($userData['password']);
            
            // Set employee role and active flag
            $userData['is_admin'] = false;
            $userData['is_active'] = true;
            $userData['is_factory'] = true;
            $userData['is_verified'] = true;
            $userData['factory_id'] = $admin->factory->id;
            
            // Create the employee
            $employee = FactoryUser::create($userData);
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم إنشاء حساب الموظف بنجاح.',
                'Employee account created successfully.'
            );
            
            return [
                'user' => $employee,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Delete an employee account.
     *
     * @param FactoryUser $admin Admin user deleting the employee
     * @param int $employeeId Employee ID to delete
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function deleteEmployee(FactoryUser $admin, int $employeeId, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                throw ValidationException::withMessages([
                    'user' => [
                        $this->getMessage($lang,
                            'ليس لديك صلاحية لحذف موظفين.',
                            'You do not have permission to delete employees.'
                        )
                    ],
                ]);
            }
            
            // Find employee
            $employee = FactoryUser::where('id', $employeeId)
                ->where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->firstOrFail();
                
            // Delete employee
            $employee->delete();
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم حذف حساب الموظف بنجاح.',
                'Employee account deleted successfully.'
            );
            
            return [
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
/**
     * Get employee list for a factory.
     *
     * @param FactoryUser $admin Admin user
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function getEmployees(FactoryUser $admin, string $lang = 'en'): array
    {
        // Verify admin is a factory admin
        if (!$admin->is_admin || !$admin->factory) {
            throw ValidationException::withMessages([
                'user' => [
                    $this->getMessage($lang,
                        'ليس لديك صلاحية لعرض الموظفين.',
                        'You do not have permission to view employees.'
                    )
                ],
            ]);
        }
        
        $employees = FactoryUser::where('factory_id', $admin->factory->id)
            ->where('is_admin', false)
            ->get();
            
        return [
            'employees' => $employees,
        ];
    }
    
    /**
     * Update employee account (Admin only).
     *
     * @param FactoryUser $admin Admin user updating the employee
     * @param int $employeeId Employee ID to update
     * @param array $userData New user data
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function updateEmployee(FactoryUser $admin, int $employeeId, array $userData, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                throw ValidationException::withMessages([
                    'user' => [
                        $this->getMessage($lang,
                            'ليس لديك صلاحية لتعديل بيانات الموظفين.',
                            'You do not have permission to update employee information.'
                        )
                    ],
                ]);
            }
            
            // Find employee
            $employee = FactoryUser::where('id', $employeeId)
                ->where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->firstOrFail();
                
            // Check username uniqueness if changed
            if (isset($userData['user_name']) && $userData['user_name'] !== $employee->user_name) {
                if (FactoryUser::where('user_name', $userData['user_name'])->exists()) {
                    throw ValidationException::withMessages([
                        'user_name' => [
                            $this->getMessage($lang,
                                'اسم المستخدم مستخدم بالفعل.',
                                'Username is already taken.'
                            )
                        ],
                    ]);
                }
            }
            
            // Check email uniqueness if changed
            if (isset($userData['email']) && $userData['email'] !== $employee->email) {
                if (FactoryUser::where('email', $userData['email'])->exists()) {
                    throw ValidationException::withMessages([
                        'email' => [
                            $this->getMessage($lang,
                                'البريد الإلكتروني مستخدم بالفعل.',
                                'Email is already in use.'
                            )
                        ],
                    ]);
                }
            }
            
            // Check phone uniqueness if changed
            if (isset($userData['phone']) && $userData['phone'] !== $employee->phone) {
                if (FactoryUser::where('phone', $userData['phone'])->exists()) {
                    throw ValidationException::withMessages([
                        'phone' => [
                            $this->getMessage($lang,
                                'رقم الهاتف مستخدم بالفعل.',
                                'Phone number is already in use.'
                            )
                        ],
                    ]);
                }
            }
            
            // Hash password if provided
            if (isset($userData['password'])) {
                $userData['password'] = Hash::make($userData['password']);
            }
            
            // Update employee
            $employee->update($userData);
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم تحديث بيانات الموظف بنجاح.',
                'Employee information updated successfully.'
            );
            
            return [
                'user' => $employee,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Set employee active status (Admin only).
     *
     * @param FactoryUser $admin Admin user
     * @param int $employeeId Employee ID
     * @param bool $active Active status
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function setEmployeeActiveStatus(FactoryUser $admin, int $employeeId, bool $active, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Verify admin is a factory admin
            if (!$admin->is_admin || !$admin->factory) {
                throw ValidationException::withMessages([
                    'user' => [
                        $this->getMessage($lang,
                            'ليس لديك صلاحية لتغيير حالة الموظفين.',
                            'You do not have permission to change employee status.'
                        )
                    ],
                ]);
            }
            
            // Find employee
            $employee = FactoryUser::where('id', $employeeId)
                ->where('factory_id', $admin->factory->id)
                ->where('is_admin', false)
                ->firstOrFail();
                
            // Update status
            $employee->is_active = $active;
            $employee->save();
            
            // If deactivating, revoke tokens
            if (!$active) {
                $employee->tokens()->delete();
            }
            
            DB::commit();
            
            $statusMessage = $active ? 
                $this->getMessage($lang, 'تفعيل', 'activated') : 
                $this->getMessage($lang, 'تعطيل', 'deactivated');
            
            $message = $this->getMessage($lang,
                "تم {$statusMessage} حساب الموظف بنجاح.",
                "Employee account {$statusMessage} successfully."
            );
            
            return [
                'user' => $employee,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Verify factory with uploaded commercial records.
     * Admin dashboard use only.
     *
     * @param int $factoryId Factory ID to verify
     * @param bool $approved Approval status
     * @param string|null $notes Rejection notes if not approved
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function verifyFactory(int $factoryId, bool $approved, ?string $notes = null, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Find factory
            $factory = Factory::findOrFail($factoryId);
            
            // Find admin user
            $admin = $factory->user;
            
            if ($approved) {
                // Activate factory
                $factory->active_status = true;
                $factory->save();
                
                // Mark admin as verified
                $admin->is_verified = true;
                $admin->save();
                
                $message = $this->getMessage($lang,
                    'تم تفعيل المصنع بنجاح.',
                    'Factory activated successfully.'
                );
                
                // Send notification to admin
                // NotificationService::sendFactoryApprovalNotification($admin);
            } else {
                // Store rejection notes
                $rejectionData = [
                    'factory_id' => $factoryId,
                    'notes' => $notes,
                    'rejected_at' => now(),
                ];
                
                // Store rejection in database
                // FactoryRejection::create($rejectionData);
                
                $message = $this->getMessage($lang,
                    'تم رفض تفعيل المصنع.',
                    'Factory activation was rejected.'
                );
                
                // Send notification to admin with rejection reason
                // NotificationService::sendFactoryRejectionNotification($admin, $notes);
            }
            
            DB::commit();
            
            return [
                'factory' => $factory,
                'admin' => $admin,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Get factory verification status.
     *
     * @param FactoryUser $user Factory user
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function getVerificationStatus(FactoryUser $user, string $lang = 'en'): array
    {
        // Check if user has factory
        if (!$user->factory) {
            throw ValidationException::withMessages([
                'user' => [
                    $this->getMessage($lang,
                        'ليس لديك مصنع مرتبط بحسابك.',
                        'You do not have a factory associated with your account.'
                    )
                ],
            ]);
        }
        
        // Get commercial records
        $commercialRecords = FactoryFile::where('factory_user_id', $user->id)
            ->where('file_type', 'commercial_record')
            ->get();
        
        // Check if factory is activated
        $isActivated = $user->factory->active_status;
        
        // Check if user is verified
        $isVerified = $user->is_verified;
        
        // Get verification message
        $verificationMessage = '';
        if ($isActivated && $isVerified) {
            $verificationMessage = $this->getMessage($lang,
                'تم تفعيل المصنع وحسابك بنجاح.',
                'Your factory and account have been successfully verified.'
            );
        } elseif ($commercialRecords->isEmpty()) {
            $verificationMessage = $this->getMessage($lang,
                'يرجى رفع السجل التجاري للمصنع لتفعيل حسابك.',
                'Please upload your factory commercial record to verify your account.'
            );
        } else {
            $verificationMessage = $this->getMessage($lang,
                'تم رفع السجل التجاري وحسابك قيد المراجعة من قبل الإدارة.',
                'Commercial record has been uploaded and your account is under review by administration.'
            );
        }
        
        return [
            'is_activated' => $isActivated,
            'is_verified' => $isVerified,
            'has_commercial_records' => !$commercialRecords->isEmpty(),
            'commercial_records' => $commercialRecords,
            'verification_message' => $verificationMessage,
        ];
    }
    
    /**
     * Get factory profile with all related data.
     *
     * @param FactoryUser $user Factory user
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function getFactoryProfile(FactoryUser $user, string $lang = 'en'): array
    {
        // Check if user has factory
        if (!$user->factory) {
            throw ValidationException::withMessages([
                'user' => [
                    $this->getMessage($lang,
                        'ليس لديك مصنع مرتبط بحسابك.',
                        'You do not have a factory associated with your account.'
                    )
                ],
            ]);
        }
        
        // Load factory with addresses
        $factory = $user->factory;
        $factory->load('addresses');
        
        // Get commercial records
        $commercialRecords = FactoryFile::where('factory_user_id', $user->id)
            ->where('file_type', 'commercial_record')
            ->get();
        
        // Get employees if user is admin
        $employees = [];
        if ($user->is_admin) {
            $employees = FactoryUser::where('factory_id', $factory->id)
                ->where('is_admin', false)
                ->get();
        }
        
        // Get verification status
        $verificationStatus = $this->getVerificationStatus($user, $lang);
        
        return [
            'user' => $user,
            'factory' => $factory,
            'addresses' => $factory->addresses,
            'main_address' => $factory->addresses->where('is_main', true)->first(),
            'commercial_records' => $commercialRecords,
            'employees' => $employees,
            'verification_status' => $verificationStatus,
        ];
    }
    
    /**
     * Block a factory user.
     * Admin dashboard use only.
     *
     * @param int $userId User ID to block
     * @param string|null $reason Block reason
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function blockFactoryUser(int $userId, ?string $reason = null, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Find user
            $user = FactoryUser::findOrFail($userId);
            
            // Block user
            $user->is_blocked = 'true';
            $user->block_reason = $reason;
            $user->save();
            
            // Revoke all tokens
            $user->tokens()->delete();
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم حظر المستخدم بنجاح.',
                'User blocked successfully.'
            );
            
            return [
                'user' => $user,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Unblock a factory user.
     * Admin dashboard use only.
     *
     * @param int $userId User ID to unblock
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function unblockFactoryUser(int $userId, string $lang = 'en'): array
    {
        try {
            DB::beginTransaction();
            
            // Find user
            $user = FactoryUser::findOrFail($userId);
            
            // Unblock user
            $user->is_blocked = null;
            $user->block_reason = null;
            $user->save();
            
            DB::commit();
            
            $message = $this->getMessage($lang,
                'تم إلغاء حظر المستخدم بنجاح.',
                'User unblocked successfully.'
            );
            
            return [
                'user' => $user,
                'message' => $message,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Get all factories with filtering options.
     * Admin dashboard use only.
     *
     * @param array $filters Filter parameters
     * @param string $lang Language code (ar/en)
     * @return array
     */
    public function getAllFactories(array $filters = [], string $lang = 'en'): array
    {
        $query = Factory::with(['user', 'addresses']);
        
        // Apply filters
        if (isset($filters['active_status']) && $filters['active_status'] !== '') {
            $query->where('active_status', $filters['active_status']);
        }
        
        if (isset($filters['search']) && $filters['search']) {
            $search = $filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('factory_name', 'LIKE', "%{$search}%")
                  ->orWhere('contact_person', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('user_name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
            });
        }
        
        if (isset($filters['city_id']) && $filters['city_id']) {
            $query->whereHas('addresses', function($q) use ($filters) {
                $q->where('city_id', $filters['city_id']);
            });
        }
        
        // Sort options
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = $filters['sort_dir'] ?? 'desc';
        $query->orderBy($sortBy, $sortDir);
        
        // Pagination
        $perPage = $filters['per_page'] ?? 10;
        $factories = $query->paginate($perPage);
        
        return [
            'factories' => $factories,
            'total' => $factories->total(),
            'per_page' => $factories->perPage(),
            'current_page' => $factories->currentPage(),
            'last_page' => $factories->lastPage(),
        ];
    }
}