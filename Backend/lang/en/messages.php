<?php

return [
  'language_not_supported'        => 'Language not supported',
  'invalid_credentials'           => 'Invalid username or password',
  'logged_out'                    => 'Logged out successfully',
  'unauthenticated'               => 'Unauthenticated',
  'forbidden'                     => 'Forbidden',
  'validation_error'              => 'Validation errors',
  'default_error'                 => 'Something went wrong, please try again later',
  'success'                       => 'Operation completed successfully',
  'login_success'                 => 'Login successful',
  'login_failed'                  => 'Failed to login',
  'logout_success'                => 'Logged out successfully',
  'logout_failed'                 => 'Failed to logout',
  'user_authenticated'            => 'User is authenticated',
  'authentication_check_failed'   => 'Failed to check authentication',
  'blocked_account'               => 'This account is blocked',
  'validation_failed'             => 'The given data is invalid.',
  'authenticated_as_admin'        => 'Authenticated as admin',
  'auth_check_error'              => 'Error checking authentication',
  'not_admin'                     => 'User is not an admin',
  'not_authenticated'             => 'Not authenticated',
  'email_already_used'            => 'Email is already in use',
  'profile_fetch_error'           => 'Error fetching profile',
  'password_change_error'         => 'Error changing password',
  'password_reset_error'          => 'Error resetting password',
  'password_reset_request_error'  => 'Error requesting password reset',
  'factory_admin_not_found'       => 'Factory admin not found',
  'factory_activated_successfully' => 'Factory activated successfully',
  'factory_deactivated_successfully' => 'Factory deactivated successfully',
  'document_access_denied'        => 'You do not have permission to access this document',
  'document_delete_denied'        => 'You do not have permission to delete this document',
  'notification_sent_successfully' => 'Notification sent successfully',
  'shipment_request_cannot_be_edited' => 'This shipment request cannot be edited because offers have been made',
  'shipment_request_cannot_be_deleted' => 'This shipment request cannot be deleted because offers have been made',
  'shipment_request_fetched_successfully' => 'Shipment request fetched successfully',
  'shipment_requests_fetched_successfully' => 'Shipment requests fetched successfully',
  'marketplace_requests_fetched_successfully' => 'Marketplace requests fetched successfully',
  'directory_creation_failed'     => 'Failed to create directory',
  'file_creation_failed'          => 'Failed to create file',
  'verification_failed'           => 'verification request already sent!',
##################################################Branches#####################################################
  'branches_required' => 'Branches field is required.',
  'branches_array' => 'Branches must be an array.',
  'shipping_company_id_prohibited' => 'You are not allowed to provide a shipping company ID.',
  'city_id_required' => 'City is required for each branch.',
  'city_id_exists' => 'Selected city does not exist.',
  'location_required' => 'Location is required.',
  'location_string' => 'Location must be a string.',
  'location_max' => 'Location may not be greater than 255 characters.',
  'phone_required' => 'Phone number is required.',
  'phone_string' => 'Phone number must be a string.',
  'phone_max' => 'Phone number may not exceed 20 characters.',
  'is_main_boolean' => 'The is_main field must be true or false.',
  'opening_time_format' => 'Opening time must be in the format HH:MM.',
  'closing_time_format' => 'Closing time must be in the format HH:MM.',
  'closing_time_after' => 'Closing time must be after opening time.',
    
  'branch_created' => 'Branch created successfully', // تم إنشاء الفرع بنجاح
  'branch_creation_failed' => 'Failed to create branch', // فشل في إنشاء الفرع
  'branches_fetched' => 'Branches fetched successfully', // تم جلب الفروع بنجاح
  'branches_fetch_failed' => 'Failed to fetch branches', // فشل في جلب الفروع
  'branch_status_toggled' => 'Branch status updated successfully', // تم تحديث حالة الفرع بنجاح
  'branch_status_toggle_failed' => 'Failed to update branch status', // فشل في تحديث حالة الفرع
  'branch_deleted' => 'Branch deleted successfully', // تم حذف الفرع بنجاح
  'branch_deletion_failed' => 'Failed to delete branch', // فشل في حذف الفرع
##################################################Offers#####################################################
  'offer_created' => 'Offer created successfully',
  'offer_updated' => 'Offer updated successfully',
  'offer_deleted' => 'Offer deleted successfully',
  'offer_locked'  => 'You cannot modify or delete this offer because it has already been processed',
  'offer_not_found' => 'Shipping offer not found.',
  'offer_creation_failed' => 'Failed to create offer',
  
  // Admin Management
  'super_admin_created' => 'Super admin created successfully',
  'super_admin_creation_failed' => 'Failed to create super admin',
  'admins_fetched' => 'Admins fetched successfully',
  'admins_fetch_failed' => 'Failed to fetch admins',
  'admin_status_toggled' => 'Admin status updated successfully',
  'admin_status_toggle_failed' => 'Failed to update admin status',
  'admin_deleted' => 'Admin deleted successfully',
  'admin_deletion_failed' => 'Failed to delete admin',
  'admin_not_found' => 'Admin not found',
  'admin_activated' => 'Admin activated successfully',
  'admin_deactivated' => 'Admin deactivated',
  'cannot_delete_own_account' => 'You cannot delete your own account',
  
  // Profile
  'profile_updated' => 'Profile updated successfully',
  'profile_update_failed' => 'Failed to update profile',
  'profile_fetched' => 'Profile fetched successfully',
  'profile_fetch_failed' => 'Failed to fetch profile',
  
  // Password
  'password_changed' => 'Password changed successfully',
  'password_change_failed' => 'Failed to change password',
  'password_reset_link_sent' => 'Password reset link has been sent to your email',
  'password_reset_link_failed' => 'Failed to send password reset link',
  'password_reset_success' => 'Password has been reset successfully',
  'password_reset_failed' => 'Failed to reset password',
  'password_reset_request_failed' => 'Failed to request password reset',
  
  // Factory Management
  'factory_registered_success' => 'Factory registered successfully. Please activate your account by adding the required documents',
  'factory_registration_failed' => 'Failed to register factory',
  'factory_verification_success' => 'Factory verified successfully',
  'factory_status_updated' => 'Factory status updated successfully',
  'factory_status_update_failed' => 'Failed to update factory status',
  'no_factory_associated' => 'You do not have a factory associated with your account',
  'verification_status' => 'Verification status fetched successfully',
  'verification_status_fetch_failed' => 'Failed to fetch verification status',
  'verification_process_failed' => 'Verification process failed',
  'pending_verifications_fetched' => 'Pending verification requests fetched successfully',
  'fetch_verification_requests_failed' => 'Failed to fetch verification requests',
  
  // Users/Employees
  'user_blocked_success' => 'User blocked successfully',
  'user_block_failed' => 'Failed to block user',
  'user_unblocked_success' => 'User unblocked successfully',
  'user_unblock_failed' => 'Failed to unblock user',
  
  // Factory Data
  'factories_fetched' => 'Factories fetched successfully',
  'factories_fetch_failed' => 'Failed to fetch factories',
  'factory_details_fetched' => 'Factory details fetched successfully',
  'factory_details_fetch_failed' => 'Failed to fetch factory details',
  'rejection_history_fetched' => 'Rejection history fetched successfully',
  'rejection_history_fetch_failed' => 'Failed to fetch rejection history',
  'factories_export_failed' => 'Failed to export factories data',
  'factory_statistics_fetched' => 'Factory statistics fetched successfully',
  'factory_statistics_fetch_failed' => 'Failed to fetch factory statistics',
  'commercial_records_fetched' => 'Commercial records fetched successfully',
  'commercial_records_fetch_failed' => 'Failed to fetch commercial records',
  
  // File/Document Management
  'file_not_found' => 'File not found',
  'document_uploaded' => 'File uploaded successfully',
  'document_upload_failed' => 'Failed to upload document',
  'document_download_failed' => 'Failed to download document',
  'document_deleted' => 'File deleted successfully',
  'document_deletion_failed' => 'Failed to delete document',
  'document_view_failed' => 'Failed to view document',
  'document_not_found' => 'File not found',
  'document_invalid' => 'Invalid file',
  'document_storage_failed' => 'Failed to store file',
  'commercial_record_uploaded' => 'Commercial record uploaded successfully. It will be reviewed soon to activate your account',
  'commercial_record_upload_failed' => 'Failed to upload commercial record',
  'document_details' => 'Document details retrieved successfully',
  
  // Notifications
  'notifications_fetched' => 'Notifications fetched successfully',
  'notifications_fetch_failed' => 'Failed to fetch notifications',
  'notification_sent' => 'Notification sent successfully',
  'notification_send_failed' => 'Failed to send notification',
  
  // Profile management
  'account_deleted' => 'Account deleted successfully',
  'account_deletion_failed' => 'Failed to delete account',
  
  // Address management
  'address_added' => 'Address added successfully',
  'address_add_failed' => 'Failed to add address',
  'address_updated' => 'Address updated successfully',
  'address_update_failed' => 'Failed to update address',
  'address_deleted' => 'Address deleted successfully',
  'address_deletion_failed' => 'Failed to delete address',
  'factory_addresses_fetched' => 'Factory addresses fetched successfully',
  'factory_addresses_fetch_failed' => 'Failed to fetch factory addresses',
  
  // Employee management
  'employee_created' => 'Employee account created successfully',
  'employee_creation_failed' => 'Failed to create employee account',
  'employee_updated' => 'Employee information updated successfully',
  'employee_update_failed' => 'Failed to update employee information',
  'employee_deleted' => 'Employee account deleted successfully',
  'employee_deletion_failed' => 'Failed to delete employee account',
  'employees_fetched' => 'Employees fetched successfully',
  'employees_fetch_failed' => 'Failed to fetch employees',
  'employee_status_updated' => 'Employee status updated successfully',
  'employee_status_update_failed' => 'Failed to change employee status',
  'no_permission_update_employee' => 'You do not have permission to update employee information',
  'no_permission_delete_employee' => 'You do not have permission to delete employees',
  'no_permission_view_employees' => 'You do not have permission to view employees',
  'factory_employees_fetched' => 'Factory employees fetched successfully',
  'factory_employees_fetch_failed' => 'Failed to fetch factory employees',
  'employee_notification_sent' => 'Notification sent to employee successfully',

  // Common Error Messages
  'server_error' => 'A server error occurred',
  'not_found' => 'The requested page does not exist',
  'method_not_allowed' => 'Method not allowed',
  'error' => 'An error occurred',
  'record_not_found' => 'Record not found',

  // Authentication/Authorization Errors
  'not_authorized' => 'You are not authorized to perform this action',
  'authentication_failed' => 'Authentication failed',
  'account_inactive' => 'Account is inactive. Please contact admin',
  'account_blocked' => 'Account is blocked',
  'contact_admin' => 'Please contact admin',
  'current_password_incorrect' => 'Current password is incorrect',
  'factory_verification_required' => 'Factory verification required',
'please_complete_verification' => 'Please complete the factory verification process before using this feature',
'verification_required' => 'Verification required',
'factory_not_verified_access_denied' => 'Factory not verified. Access denied',
'factory_verification_pending' => 'Factory verification request is under review',
'factory_verification_required_for_action' => 'Factory verification is required to perform this action',
'account_status_PENDING' => 'Pending',
'account_status_VERIFIED' => 'Verified',
'account_status_ACTIVE' => 'Active',
'account_status_BLOCKED' => 'Blocked',
'account_status_REJECTED' => 'Rejected',

// Recipient Fields
'receiver_address_required' => 'Recipient address is required',
'receiver_address_invalid' => 'Recipient address is invalid',
'receiver_address_too_long' => 'Recipient address is too long',

// Shipments
'shipment_request_updated_successfully' => 'Shipment request updated successfully',
'shipment_request_deleted_successfully' => 'Shipment request deleted successfully',
'shipment_request_fetched' => 'Shipment request details fetched successfully',
'shipment_requests_fetched' => 'Shipment requests fetched successfully',

// Documents
'commercial_record_updated' => 'Commercial record updated successfully',
'document_updated' => 'Document updated successfully',

// Authentication
'unauthorized' => 'Unauthorized',
'unauthorized_access' => 'Unauthorized access',

// Addresses
'address_not_found' => 'Address not found',
'address_fetched_successfully' => 'Address details fetched successfully',
'address_fetch_failed' => 'Failed to fetch address details',

// Verification Errors
'verification_message' => 'Verification message',
'email_not_found' => 'We cannot find a user with that email address',
'factory_and_account_verification_required' => 'Factory and account verification required to use this feature',
'factory_verification_completed' => 'Factory verification process completed successfully',
'factory_verification_in_progress' => 'Factory verification process is in progress',
'cannot_perform_action_unverified' => 'Cannot perform this action on an unverified factory',

// Employee Messages
'factory_verification_required_for_employee_management' => 'Factory verification required for employee management',
'factory_verification_required_for_shipping' => 'Factory verification required for creating shipment requests',

// Other Messages
'factory_verification_instructions' => 'To complete verification, please upload your factory commercial record',
'factory_verification_waiting' => 'Verification request received and is currently under review',
'factory_verification_rejection_reason' => 'Factory verification rejection reason',
  // Registration and Account Validation
  'username_taken' => 'Username is already taken',
  'email_taken' => 'Email is already in use',
  'phone_taken' => 'Phone number is already in use',
  'first_name_required' => 'First name is required',
  'last_name_required' => 'Last name is required',
  'user_name_required' => 'Username is required',
  'email_required' => 'Email is required',
  'password_required' => 'Password is required',
  'user_not_found' => 'User not found',
  'user_name_unique' => 'Username is already taken.',
  'password_min' => 'Password must be at least 8 characters.',
  'password_confirmed' => 'Password confirmation does not match.',
  'phone_invalid' => 'Phone number is invalid. It must be a Syrian number.',
  'phone_unique' => 'Phone number is already in use.',
  'email_invalid' => 'Email is not valid.',
  'email_unique' => 'Email is already in use.',
  'factory_name_required' => 'Factory name is required.',
  'commercial_record_mimes' => 'Commercial record must be a JPG, JPEG, PNG, or PDF file.',
  'commercial_record_max' => 'Commercial record must not exceed 5MB.',


  // Factory Verification/Status
  'factory_error' => 'An error occurred in factory management',
  'factory_verified' => 'Factory verified successfully',
  'factory_verification_rejected' => 'Factory verification was rejected',
  'factory_not_activated' => 'Factory is not activated',
  'factory_not_verified' => 'Factory is not verified',
  'factory_blocked' => 'Factory is blocked',
  'factory_not_active' => 'Factory is not active. Please activate the factory first',
  'factory_not_found' => 'Factory not found',
  'factory_activated' => 'Factory activated successfully',
  'factory_deactivated' => 'Factory deactivated',
  'factory_verified_title' => 'Factory Verified',
  'factory_verified_body' => 'Your factory has been verified successfully and your account is now active',
  'factory_rejected_title' => 'Factory Verification Rejected',
  'factory_rejected_body' => 'Your factory verification was rejected. Please review the reason and contact administration',
  'factory_activated_title' => 'Factory Activated',
  'factory_activated_body' => 'Your factory has been activated successfully',
  'factory_deactivated_title' => 'Factory Deactivated',
  'factory_deactivated_body' => 'Your factory has been deactivated',
  'factory_and_account_verified' => 'Your factory and account have been successfully verified',
  'upload_commercial_record_required' => 'Please upload your factory commercial record to verify your account',
  'commercial_record_under_review' => 'Commercial record has been uploaded and your account is under review by administration',
  // File Management
  'document_invalid_type' => 'Invalid file type',
  'document_invalid_content' => 'Invalid file content',
  'document_size_exceeded' => 'File size exceeded',
  'too_many_commercial_records' => 'Maximum number of commercial records exceeded',
  'invalid_file' => 'Invalid file',
  'file_limit_exceeded' => 'File limit exceeded',
  'file_upload_failed' => 'Failed to upload file',
  'file_download_failed' => 'Failed to download file',
  
  // Permissions
  'employee_operation_failed' => 'Employee operation failed',
  'address_operation_failed' => 'Address operation failed',
  'no_permission_create_employees' => 'You do not have permission to create employees',
  'no_permission_change_employee_status' => 'You do not have permission to change employee status',
  'no_permission_view_factory_statistics' => 'You do not have permission to view factory statistics',
  
  // Status Updates
  'employee_activated' => 'Employee account activated successfully',
  'employee_deactivated' => 'Employee account deactivated successfully',
  'cannot_delete_with_active_shipments' => 'Cannot delete account while there are active shipments',
  
  // Verification Process
  'verification_request_failed' => 'Verification request failed',
  'verification_rejected' => 'Verification request was rejected',
  'token_invalid' => 'This password reset token is invalid',
  'token_expired' => 'This password reset token has expired',
  'token_invalid_or_expired' => 'This password reset token is invalid or has expired',



  'deleted-successfully' => 'The record has been deleted successfully.',

  // Transferred Materials
  'materials_fetched' => 'Material categories fetched successfully.',
  'material_fetched' => 'Material category details fetched successfully.',
  'material_created' => 'Material category created successfully.',
  'material_updated' => 'Material category updated successfully.',
  'material_deleted' => 'Material category deleted successfully.',
  'material_not_found' => 'Material category not found.',
  'material_already_exists' => 'A material category with this name already exists.',
  'material_in_use' => 'Cannot delete this material category as it is being used in shipments.',
  'material_name_required' => 'Material category name is required.',
  'material_name_too_long' => 'Material category name is too long (maximum 45 characters).',
  'material_creation_failed' => 'Failed to create material category.',
  'material_update_failed' => 'Failed to update material category.',
  'material_deletion_failed' => 'Failed to delete material category.',
  'materials_fetch_failed' => 'Failed to fetch material categories.',
  'material_fetch_failed' => 'Failed to fetch material category details.',

  // Shipment Types and Statuses
  'door_to_door' => 'Door-to-door',
  'partial' => 'Partial',
  'status_pending' => 'Pending',
  'status_in_progress' => 'In Progress',
  'status_completed' => 'Completed',
  'status_cancelled' => 'Cancelled',

  // Shipment Messages
  'shipment_request_created' => 'Shipment request created successfully.',
  'shipment_request_updated' => 'Shipment request updated successfully.',
  'shipment_request_deleted' => 'Shipment request deleted successfully.',
  'shipment_request_creation_failed' => 'Failed to create shipment request.',
  'shipment_request_update_failed' => 'Failed to update shipment request.',
  'shipment_request_deletion_failed' => 'Failed to delete shipment request.',
  'shipment_request_not_found' => 'Shipment request not found.',
  'cannot_edit_shipment_with_offers' => 'Cannot edit a shipment request that has offers.',
  'cannot_delete_shipment_with_offers' => 'Cannot delete a shipment request that has offers.',
  'recipients_required' => 'At least one recipient is required.',
  'only_one_recipient_for_door_to_door' => 'Only one recipient is allowed for door-to-door shipments.',
  'at_least_one_recipient_required' => 'At least one recipient is required.',
  'city_not_found' => 'The specified city was not found.',
  'shipments_required' => 'At least one shipment item is required.',
  'at_least_one_shipment_required' => 'At least one shipment item is required.',
  'category_not_found' => 'The specified category was not found.',
  'shipment_offers_fetched' => 'Shipment offers fetched successfully.',
  'door_to_door_only_one_recipient' => 'Door-to-door shipments can only have one recipient.',

  'shipment_request_details' => 'Shipment request details',
  'shipment_requests_list' => 'Shipment requests list',
  'marketplace' => 'Marketplace shipment requests',
  
  // Validation messages
  'factory_address_required' => 'Factory address is required',
  'factory_address_invalid' => 'Factory address is invalid',
  'customs_document_required' => 'Customs document is required',
  'customs_document_format_invalid' => 'Customs document format is invalid. Supported formats: PDF, JPG, JPEG, PNG',
  'shipping_type_required' => 'Shipping type is required',
  'shipping_type_invalid' => 'Shipping type is invalid. Must be either "door-to-door" or "partial"',
  'is_express_required' => 'Express shipping option is required',
  'is_express_invalid' => 'Express shipping value is invalid',
  
  // Recipient messages
  'receiver_name_required' => 'Recipient name is required',
  'receiver_phone_required' => 'Recipient phone number is required',
  'receiver_national_id_required' => 'Recipient national ID is required',
  'receiver_city_required' => 'Recipient city is required',
  'receiver_city_invalid' => 'Recipient city is invalid',
  'receiver_latitude_required' => 'Recipient location latitude is required',
  'receiver_longitude_required' => 'Recipient location longitude is required',
  'receiver_name_invalid' => 'Recipient name is invalid',
  'receiver_phone_invalid' => 'Recipient phone number is invalid',
  'receiver_national_id_invalid' => 'Recipient national ID is invalid',
  'receiver_latitude_invalid' => 'Recipient location latitude is invalid',
  'receiver_longitude_invalid' => 'Recipient location longitude is invalid',
  
  // Shipment items messages
  'shipments_must_be_array' => 'Shipments must be an array',
  'shipments_at_least_one' => 'At least one shipment item is required',
  'shipment_name_required' => 'Shipment name is required',
  'shipment_category_required' => 'Shipment category is required',
  'shipment_category_invalid' => 'Shipment category is invalid',
  'shipment_fragile_status_required' => 'Fragile status is required',
  'shipment_fragile_status_invalid' => 'Fragile status value is invalid',
  'shipment_item_not_found' => 'Shipment item not found',
  'shipment_image_must_be_file' => 'Shipment image must be a valid file',
  'shipment_image_format_invalid' => 'Shipment image format is invalid. Accepted formats are: jpg, jpeg, png',
  'shipment_image_size_exceeded' => 'Shipment image size exceeds the allowed limit (5MB)',
  'shipment_image_failed_upload' => 'Failed to upload shipment image. Please try again',
  'shipment_description_too_long' => 'Shipment description is too long. Maximum is 500 characters',
  
  // Customs document messages
  'customs_document_must_be_file' => 'Customs document must be a valid file',
  'customs_document_size_exceeded' => 'Customs document size exceeds the allowed limit (5MB)',
  'customs_document_failed_upload' => 'Failed to upload customs document. Please try again',
  
  // Address validation
  'city_required' => 'City is required',
  'city_must_be_numeric' => 'City ID must be numeric',
  'city_not_exists' => 'Selected city does not exist',
  'latitude_required' => 'Latitude is required',
  'latitude_must_be_numeric' => 'Latitude must be numeric',
  'longitude_required' => 'Longitude is required',
  'longitude_must_be_numeric' => 'Longitude must be numeric',
  'address_required' => 'Address is required',
  'address_must_be_string' => 'Address must be a string',
  'address_too_long' => 'Address cannot exceed 255 characters',
  'is_main_must_be_boolean' => 'Main address value must be true or false',
  
  // Password change validation
  'old_password_required' => 'Current password is required',
  'old_password_must_be_string' => 'Current password must be a string',
  'new_password_required' => 'New password is required',
  'new_password_must_be_string' => 'New password must be a string',
  'new_password_min_length' => 'New password must be at least 8 characters long',
  'new_password_confirmation_mismatch' => 'New password confirmation does not match',
  'new_password_must_be_different' => 'New password must be different from current password',
  'password_confirmation_mismatch' => 'The password confirmation does not match.',

  'first_name_string' => 'First name must be a string',
  'last_name_string' => 'Last name must be a string',
  'phone_regex' => 'Phone number is invalid, must be a Syrian number',
  'factory_name_string' => 'Factory name must be a string',
  'address_string' => 'Address must be a string',
  // Other messages
  'no_permission' => 'You do not have permission to perform this action',
  'item_not_found' => 'Item not found',
  'offers_exist' => 'Cannot edit or delete shipment request because it has offers',

  'cities_fetched_successfully' => 'Cities fetched successfully',
  'failed_to_fetch_cities' => 'Failed to fetch cities',
  
  // Admin Service Error Types
  'admin_creation_error' => 'Error creating admin',
  'admins_fetch_error' => 'Error fetching admins',
  'admin_status_toggle_error' => 'Error toggling admin status',
  'admin_deletion_error' => 'Error deleting admin',
  'login_error' => 'Login error',
  'logout_error' => 'Logout error',

'factory_public_details_fetched' => 'Factory details fetched successfully',
'factory_public_details_fetch_failed' => 'Failed to fetch factory details',
'factories_list_fetched' => 'Factories list fetched successfully',
'factories_list_fetch_failed' => 'Failed to fetch factories list',

'commercial_register_updated' => 'Commercial Register has been updated successfully',
'wait_for_verification' => 'Your Commercial Register has been uploaded and your account is under review by administration',
];