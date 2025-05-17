<?php

return [
    ##################################################Responses#####################################################
    'added-successfully'        => 'تمت الإضافة بنجاح',
    'deleted-successfully'      => 'تم الحذف بنجاح',
    'updated-successfully'      => 'تم التعديل بنجاح',
    'created-successfully'      => 'تمت الإضافة بنجاح',
    'language_not_supported'    => 'اللغة غير مدعومة',
    'validation_failed'         => 'البيانات المدخلة غير صالحة.',
    ##################################################Auth#####################################################
    'invalid_credentials'       => 'اسم المستخدم أو كلمة المرور غير صحيحة',
    'logged_out'                => 'تم تسجيل الخروج بنجاح',
    'unauthenticated'           => 'غير مصرح',
    'forbidden'                 => 'ممنوع الوصول',
    'validation_error'          => 'أخطاء في التحقق من البيانات',
    'default_error'             => 'حدث خطأ ما، يرجى المحاولة لاحقاً',
    'success'                   => 'تمت العملية بنجاح',
    'blocked_account'           => 'هذا الحساب محظور',
    'verification_failed'       => '!تم إرسال طلب التحقق بالفعل',
    ##################################################Branches#####################################################
    'branches_required'         => 'حقل الفروع مطلوب.',
    'branches_array'            => 'يجب أن يكون الفروع مصفوفة.',
    'shipping_company_id_prohibited' => 'غير مسموح إرسال رقم شركة الشحن.',
    'city_id_required'          => 'المدينة مطلوبة لكل فرع.',
    'city_id_exists'            => 'المدينة المختارة غير موجودة.',
    'location_required'         => 'الموقع مطلوب.',
    'location_string'           => 'الموقع يجب أن يكون نصًا.',
    'location_max'              => 'الموقع يجب ألا يزيد عن 255 حرفًا.',
    'phone_required'            => 'رقم الهاتف مطلوب.',
    'phone_string'              => 'رقم الهاتف يجب أن يكون نصًا.',
    'phone_max'                 => 'رقم الهاتف يجب ألا يزيد عن 20 حرفًا.',
    'is_main_boolean'           => 'حقل الفرع الرئيسي يجب أن يكون صحيح أو خطأ.',
    'opening_time_format'       => 'وقت الفتح يجب أن يكون بالتنسيق HH:MM.',
    'closing_time_format'       => 'وقت الإغلاق يجب أن يكون بالتنسيق HH:MM.',
    'closing_time_after'        => 'وقت الإغلاق يجب أن يكون بعد وقت الفتح.',
    'branch_created'            => 'تم إنشاء الفرع بنجاح', // Branch created successfully
    'branch_creation_failed'    => 'فشل في إنشاء الفرع', // Failed to create branch
    'branches_fetched'          => 'تم جلب الفروع بنجاح', // Branches fetched successfully
    'branches_fetch_failed'     => 'فشل في جلب الفروع', // Failed to fetch branches
    'branch_status_toggled'     => 'تم تحديث حالة الفرع بنجاح', // Branch status updated successfully
    'branch_status_toggle_failed' => 'فشل في تحديث حالة الفرع', // Failed to update branch status
    'branch_deleted'            => 'تم حذف الفرع بنجاح', // Branch deleted successfully
    'branch_deletion_failed'    => 'فشل في حذف الفرع', // Failed to delete branch
    ##################################################Offers#####################################################
    'offer_created'             => 'تم إنشاء العرض بنجاح',
    'offer_updated'             => 'تم تعديل العرض بنجاح',
    'offer_deleted'             => 'تم حذف العرض بنجاح',
    'offer_locked'              => 'لا يمكنك تعديل أو حذف هذا العرض لأنه تمت معالجته',
    'offer_not_found'           => 'عرض الشحن غير موجود',
    'offer_creation_failed'     => 'فشل في إنشاء العرض',

    
    // المصادقة
    'login_success' => 'تم تسجيل الدخول بنجاح',
    'login_failed' => 'فشل في تسجيل الدخول',
    'logout_success' => 'تم تسجيل الخروج بنجاح',
    'logout_failed' => 'فشل في تسجيل الخروج',
    'user_authenticated' => 'المستخدم مصرح به',
    'authentication_check_failed' => 'فشل في التحقق من المصادقة',
    'authenticated_as_admin' => 'تم المصادقة كمشرف',
    'auth_check_error' => 'خطأ في التحقق من المصادقة',
    
    'super_admin_created' => 'تم إنشاء المشرف بنجاح',
    'super_admin_creation_failed' => 'فشل في إنشاء المشرف',
    'admins_fetched' => 'تم جلب المشرفين بنجاح',
    'admins_fetch_failed' => 'فشل في جلب المشرفين',
    'admin_status_toggled' => 'تم تحديث حالة المشرف بنجاح',
    'admin_status_toggle_failed' => 'فشل في تحديث حالة المشرف',
    'admin_deleted' => 'تم حذف المشرف بنجاح',
    'admin_deletion_failed' => 'فشل في حذف المشرف',
    'admin_not_found' => 'المشرف غير موجود',
    'admin_activated' => 'تم تفعيل حساب المشرف بنجاح',
    'admin_deactivated' => 'تم تعطيل حساب المشرف',
    'not_admin' => 'المستخدم ليس مشرفًا',
    'cannot_delete_own_account' => 'لا يمكنك حذف حسابك الخاص',
    'not_authenticated' => 'غير مصرح',
    
    // Profile
    'profile_updated' => 'تم تحديث الملف الشخصي بنجاح',
    'profile_update_failed' => 'فشل في تحديث الملف الشخصي',
    'profile_fetched' => 'تم جلب الملف الشخصي بنجاح',
    'profile_fetch_failed' => 'فشل في جلب الملف الشخصي',
    'profile_fetch_error' => 'خطأ في جلب الملف الشخصي',
    'email_already_used' => 'البريد الإلكتروني مستخدم بالفعل',
    
    // Password
    'password_changed' => 'تم تغيير كلمة المرور بنجاح',
    'password_change_failed' => 'فشل في تغيير كلمة المرور',
    'password_change_error' => 'خطأ في تغيير كلمة المرور',
    'password_reset_link_sent' => 'تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني',
    'password_reset_link_failed' => 'فشل في إرسال رابط إعادة تعيين كلمة المرور',
    'password_reset_success' => 'تم إعادة تعيين كلمة المرور بنجاح',
    'password_reset_failed' => 'فشل في إعادة تعيين كلمة المرور',
    'password_reset_request_failed' => 'فشل في طلب إعادة تعيين كلمة المرور',
    'password_reset_error' => 'خطأ في إعادة تعيين كلمة المرور',
    'password_reset_request_error' => 'خطأ في طلب إعادة تعيين كلمة المرور',
    
    // Factory Management
    'factory_registered_success' => 'تم تسجيل المصنع بنجاح. يرجى تفعيل الحساب عن طريق إضافة المستندات المطلوبة',
    'factory_registration_failed' => 'فشل في تسجيل المصنع',
    'factory_verification_success' => 'تم التحقق من المصنع بنجاح',
    'factory_status_updated' => 'تم تحديث حالة المصنع بنجاح',
    'factory_status_update_failed' => 'فشل في تحديث حالة المصنع',
    'no_factory_associated' => 'ليس لديك مصنع مرتبط بحسابك',
    'verification_status' => 'تم جلب حالة التحقق بنجاح',
    'verification_status_fetch_failed' => 'فشل في جلب حالة التحقق',
    'verification_process_failed' => 'فشل في عملية التحقق',
    'pending_verifications_fetched' => 'تم جلب طلبات التحقق المعلقة بنجاح',
    'fetch_verification_requests_failed' => 'فشل في جلب طلبات التحقق',
    'factory_admin_not_found' => 'مدير المصنع غير موجود',
    'factory_activated_successfully' => 'تم تفعيل المصنع بنجاح',
    'factory_deactivated_successfully' => 'تم تعطيل المصنع بنجاح',
    
    // Users/Employees
    'user_blocked_success' => 'تم حظر المستخدم بنجاح',
    'user_block_failed' => 'فشل في حظر المستخدم',
    'user_unblocked_success' => 'تم إلغاء حظر المستخدم بنجاح',
    'user_unblock_failed' => 'فشل في إلغاء حظر المستخدم',
    
    // Factory Data
    'factories_fetched' => 'تم جلب المصانع بنجاح',
    'factories_fetch_failed' => 'فشل في جلب المصانع',
    'factory_details_fetched' => 'تم جلب تفاصيل المصنع بنجاح',
    'factory_details_fetch_failed' => 'فشل في جلب تفاصيل المصنع',
    'rejection_history_fetched' => 'تم جلب سجل الرفض بنجاح',
    'rejection_history_fetch_failed' => 'فشل في جلب سجل الرفض',
    'factories_export_failed' => 'فشل في تصدير بيانات المصانع',
    'factory_statistics_fetched' => 'تم جلب إحصائيات المصانع بنجاح',
    'factory_statistics_fetch_failed' => 'فشل في جلب إحصائيات المصانع',
    'commercial_records_fetched' => 'تم جلب السجلات التجارية بنجاح',
    'commercial_records_fetch_failed' => 'فشل في جلب السجلات التجارية',
    'directory_creation_failed' => 'فشل في إنشاء المجلد',
    'file_creation_failed' => 'فشل في إنشاء الملف',
    
    // File/Document Management
    'file_not_found' => 'الملف غير موجود',
    'document_uploaded' => 'تم رفع الملف بنجاح',
    'document_upload_failed' => 'فشل في رفع الملف',
    'document_download_failed' => 'فشل في تحميل الملف',
    'document_deleted' => 'تم حذف الملف بنجاح',
    'document_deletion_failed' => 'فشل في حذف الملف',
    'document_view_failed' => 'فشل في عرض الملف',
    'document_not_found' => 'الملف غير موجود',
    'document_invalid' => 'الملف غير صالح',
    'document_storage_failed' => 'فشل في تخزين الملف',
    'commercial_record_uploaded' => 'تم رفع السجل التجاري بنجاح. سيتم مراجعته قريبًا لتفعيل الحساب',
    'commercial_record_upload_failed' => 'فشل في رفع السجل التجاري',
    'document_access_denied' => 'ليس لديك صلاحية للوصول إلى هذا الملف',
    'document_delete_denied' => 'ليس لديك صلاحية لحذف هذا الملف',
    
    // Notifications
    'notifications_fetched' => 'تم جلب الإشعارات بنجاح',
    'notifications_fetch_failed' => 'فشل في جلب الإشعارات',
    'notification_sent' => 'تم إرسال الإشعار بنجاح',
    'notification_send_failed' => 'فشل في إرسال الإشعار',
    'notification_sent_successfully' => 'تم إرسال الإشعار بنجاح',
    
    // Profile management
    'account_deleted' => 'تم حذف الحساب بنجاح',
    'account_deletion_failed' => 'فشل في حذف الحساب',
    
    // Address management
    'address_added' => 'تم إضافة العنوان بنجاح',
    'address_add_failed' => 'فشل في إضافة العنوان',
    'address_updated' => 'تم تحديث العنوان بنجاح',
    'address_update_failed' => 'فشل في تحديث العنوان',
    'address_deleted' => 'تم حذف العنوان بنجاح',
    'address_deletion_failed' => 'فشل في حذف العنوان',
    'factory_addresses_fetched' => 'تم جلب عناوين المصنع بنجاح',
    'factory_addresses_fetch_failed' => 'فشل في جلب عناوين المصنع',
    
    // Employee management
    'employee_created' => 'تم إنشاء حساب الموظف بنجاح',
    'employee_creation_failed' => 'فشل في إنشاء حساب الموظف',
    'employee_updated' => 'تم تحديث بيانات الموظف بنجاح',
    'employee_update_failed' => 'فشل في تعديل بيانات الموظف',
    'employee_deleted' => 'تم حذف حساب الموظف بنجاح',
    'employee_deletion_failed' => 'فشل في حذف حساب الموظف',
    'employees_fetched' => 'تم جلب الموظفين بنجاح',
    'employees_fetch_failed' => 'فشل في جلب الموظفين',
    'employee_status_updated' => 'تم تحديث حالة الموظف بنجاح',
    'employee_status_update_failed' => 'فشل في تغيير حالة الموظف',
    'no_permission_update_employee' => 'ليس لديك صلاحية لتعديل بيانات الموظفين',
    'no_permission_delete_employee' => 'ليس لديك صلاحية لحذف موظفين',
    'no_permission_view_employees' => 'ليس لديك صلاحية لعرض الموظفين',
    'factory_employees_fetched' => 'تم جلب موظفي المصنع بنجاح',
    'factory_employees_fetch_failed' => 'فشل في جلب موظفي المصنع',
    'employee_notification_sent' => 'تم إرسال الإشعار للموظف بنجاح',

    // Common Error Messages
    'server_error' => 'حدث خطأ في الخادم',
    'not_found' => 'الصفحة المطلوبة غير موجودة',
    'method_not_allowed' => 'طريقة الطلب غير مسموح بها',
    'error' => 'حدث خطأ',
    'record_not_found' => 'السجل غير موجود',

    // Authentication/Authorization Errors
    'not_authorized' => 'ليس لديك صلاحية للقيام بهذه العملية',
    'authentication_failed' => 'فشل في عملية المصادقة',
    'account_inactive' => 'الحساب غير نشط. يرجى التواصل مع الإدارة',
    'account_blocked' => 'الحساب محظور',
    'contact_admin' => 'يرجى التواصل مع الإدارة',
    'current_password_incorrect' => 'كلمة المرور الحالية غير صحيحة',
    
    // Registration and Account Validation
    'username_taken' => 'اسم المستخدم مستخدم بالفعل',
    'email_taken' => 'البريد الإلكتروني مستخدم بالفعل',
    'phone_taken' => 'رقم الهاتف مستخدم بالفعل',
    'first_name_required' => 'الاسم الأول مطلوب',
    'last_name_required' => 'الاسم الأخير مطلوب',
    'user_name_required' => 'اسم المستخدم مطلوب',
    'email_required' => 'البريد الإلكتروني مطلوب',
    'password_required' => 'كلمة المرور مطلوبة',
    'user_not_found' => 'المستخدم غير موجود',
    
    // Factory Verification/Status
    'factory_error' => 'حدث خطأ في إدارة المصنع',
    'factory_verified' => 'تم التحقق من المصنع بنجاح',
    'factory_verification_rejected' => 'تم رفض التحقق من المصنع',
    'factory_not_activated' => 'المصنع غير مفعل',
    'factory_not_verified' => 'المصنع غير متحقق منه',
    'factory_blocked' => 'المصنع محظور',
    'factory_not_active' => 'المصنع غير نشط. يرجى تفعيل المصنع أولاً',
    'factory_not_found' => 'المصنع غير موجود',
    'factory_activated' => 'تم تفعيل المصنع بنجاح',
    'factory_deactivated' => 'تم تعطيل المصنع',
    'factory_verified_title' => 'تم التحقق من المصنع',
    'factory_verified_body' => 'تم التحقق من المصنع بنجاح والحساب مفعل الآن',
    'factory_rejected_title' => 'تم رفض التحقق من المصنع',
    'factory_rejected_body' => 'تم رفض التحقق من المصنع. يرجى مراجعة السبب والتواصل مع الإدارة',
    'factory_activated_title' => 'تم تفعيل المصنع',
    'factory_activated_body' => 'تم تفعيل مصنعك بنجاح',
    'factory_deactivated_title' => 'تم تعطيل المصنع',
    'factory_deactivated_body' => 'تم تعطيل مصنعك',
    'factory_and_account_verified' => 'تم تفعيل المصنع وحسابك بنجاح',
    'upload_commercial_record_required' => 'يرجى رفع السجل التجاري للمصنع لتفعيل حسابك',
    'commercial_record_under_review' => 'تم رفع السجل التجاري وحسابك قيد المراجعة من قبل الإدارة',
    
    // File Management
    'document_invalid_type' => 'نوع الملف غير صالح',
    'document_invalid_content' => 'محتوى الملف غير صالح',
    'document_size_exceeded' => 'حجم الملف تجاوز الحد المسموح به',
    'too_many_commercial_records' => 'تجاوزت الحد الأقصى لعدد السجلات التجارية',
    'invalid_file' => 'الملف غير صالح',
    'file_limit_exceeded' => 'تجاوزت الحد الأقصى لعدد الملفات',
    'file_upload_failed' => 'فشل في رفع الملف',
    'file_download_failed' => 'فشل في تنزيل الملف',
    
    // Permissions
    'employee_operation_failed' => 'فشل في عملية الموظف',
    'address_operation_failed' => 'فشل في عملية العنوان',
    'no_permission_create_employees' => 'ليس لديك صلاحية لإنشاء موظفين',
    'no_permission_change_employee_status' => 'ليس لديك صلاحية لتغيير حالة الموظفين',
    'no_permission_view_factory_statistics' => 'ليس لديك صلاحية لعرض إحصائيات المصنع',
    
    // Status Updates
    'employee_activated' => 'تم تفعيل حساب الموظف بنجاح',
    'employee_deactivated' => 'تم تعطيل حساب الموظف بنجاح',
    'cannot_delete_with_active_shipments' => 'لا يمكن حذف الحساب بينما توجد شحنات نشطة',
    
    // Verification Process
    'verification_request_failed' => 'فشل في طلب التحقق',
    'verification_rejected' => 'تم رفض طلب التحقق',
    'token_invalid' => 'رمز إعادة التعيين غير صالح',
    'token_expired' => 'رمز إعادة التعيين منتهي الصلاحية',
    'token_invalid_or_expired' => 'رمز إعادة التعيين غير صالح أو منتهي الصلاحية',

    // Transferred Materials
    'materials_fetched' => 'تم جلب فئات المواد بنجاح',
    'material_fetched' => 'تم جلب فئة المواد بنجاح',
    'material_created' => 'تم إنشاء فئة المواد بنجاح',
    'material_updated' => 'تم تحديث فئة المواد بنجاح',
    'material_deleted' => 'تم حذف فئة المواد بنجاح',
    'material_not_found' => 'فئة المواد غير موجودة',
    'material_already_exists' => 'يوجد فئة مواد بنفس الاسم بالفعل',
    'material_in_use' => 'لا يمكن حذف فئة المواد لأنها مستخدمة في شحنات',
    'material_name_required' => 'اسم فئة المواد مطلوب',
    'material_name_too_long' => 'اسم فئة المواد طويل جدًا',
    'material_creation_failed' => 'فشل إنشاء فئة المواد',
    'material_update_failed' => 'فشل تحديث فئة المواد',
    'material_deletion_failed' => 'فشل حذف فئة المواد',
    'materials_fetch_failed' => 'فشل في جلب فئات المواد',
    'material_fetch_failed' => 'فشل في جلب تفاصيل فئة المواد',

    // تنسيقات النص الثابتة
    'door_to_door' => 'من الباب للباب',
    'partial' => 'جزئي',
    'status_pending' => 'قيد الانتظار',
    'status_in_progress' => 'قيد التنفيذ',
    'status_completed' => 'مكتمل',
    'status_cancelled' => 'ملغي',

    // Shipment Messages
    'shipment_request_created' => 'تم إنشاء طلب الشحن بنجاح',
    'shipment_request_updated' => 'تم تحديث طلب الشحن بنجاح',
    'shipment_request_deleted' => 'تم حذف طلب الشحن بنجاح',
    'shipment_request_details' => 'تفاصيل طلب الشحن',
    'shipment_requests_list' => 'قائمة طلبات الشحن',
    'marketplace' => 'قائمة طلبات الشحن في السوق',
    'shipment_request_creation_failed' => 'فشل في إنشاء طلب الشحن',
    'shipment_request_update_failed' => 'فشل في تحديث طلب الشحن',
    'shipment_request_deletion_failed' => 'فشل في حذف طلب الشحن',
    'shipment_request_not_found' => 'طلب الشحن غير موجود',
    'cannot_edit_shipment_with_offers' => 'لا يمكن تعديل طلب الشحن الذي يحتوي على عروض',
    'cannot_delete_shipment_with_offers' => 'لا يمكن حذف طلب الشحن الذي يحتوي على عروض',
    'recipients_required' => 'يجب إضافة مستلم واحد على الأقل',
    'only_one_recipient_for_door_to_door' => 'الشحن من الباب إلى الباب يسمح بمستلم واحد فقط',
    'at_least_one_recipient_required' => 'يجب إضافة مستلم واحد على الأقل',
    'city_not_found' => 'المدينة المحددة غير موجودة',
    'shipments_required' => 'يجب إضافة شحنة واحدة على الأقل',
    'at_least_one_shipment_required' => 'يجب إضافة شحنة واحدة على الأقل',
    'category_not_found' => 'الفئة المحددة غير موجودة',
    'shipment_offers_fetched' => 'تم جلب عروض الشحن بنجاح',
    'door_to_door_only_one_recipient' => 'الشحن من الباب إلى الباب يسمح بمستلم واحد فقط',
    'shipment_request_cannot_be_edited' => 'لا يمكن تعديل طلب الشحن هذا لأنه يحتوي على عروض',
    'shipment_request_cannot_be_deleted' => 'لا يمكن حذف طلب الشحن هذا لأنه يحتوي على عروض',
    'shipment_request_fetched_successfully' => 'تم جلب تفاصيل طلب الشحن بنجاح',
    'shipment_request_fetch_failed' => 'فشل في جلب تفاصيل طلب الشحن',
    'shipment_requests_fetched_successfully' => 'تم جلب طلبات الشحن بنجاح',
    'shipment_requests_fetch_failed' => 'فشل في جلب طلبات الشحن',
    'marketplace_requests_fetched_successfully' => 'تم جلب طلبات الشحن في السوق بنجاح',
    'marketplace_requests_fetch_failed' => 'فشل في جلب طلبات الشحن في السوق',
    // Validation - Factory Address
    'factory_address_required' => 'عنوان المصنع مطلوب',
    'factory_address_invalid' => 'عنوان المصنع غير صالح',
    'customs_document_required' => 'وثيقة الجمارك مطلوبة',
    'customs_document_format_invalid' => 'صيغة وثيقة الجمارك غير صالحة. الصيغ المدعومة: PDF, JPG, JPEG, PNG',
    'shipping_type_required' => 'نوع الشحن مطلوب',
    'shipping_type_invalid' => 'نوع الشحن غير صالح. يجب أن يكون إما "door-to-door" أو "partial"',
    'is_express_required' => 'خيار الشحن السريع مطلوب',
    'is_express_invalid' => 'قيمة خيار الشحن السريع غير صالحة',
    'factory_verification_required' => 'التحقق من المصنع مطلوب',
'please_complete_verification' => 'يرجى إكمال عملية التحقق من المصنع الخاص بك قبل استخدام هذه الميزة',
'verification_required' => 'التحقق مطلوب',
'factory_not_verified_access_denied' => 'المصنع غير متحقق منه. تم رفض الوصول',
'factory_verification_pending' => 'طلب التحقق من المصنع قيد المراجحة',
'factory_verification_required_for_action' => 'يجب التحقق من المصنع لتنفيذ هذا الإجراء',
'account_status_PENDING' => 'قيد الانتظار',
'account_status_VERIFIED' => 'تم التحقق',
'account_status_ACTIVE' => 'نشط',
'account_status_BLOCKED' => 'محظور',
'account_status_REJECTED' => 'مرفوض',

// حقول المستلم
'receiver_address_required' => 'عنوان المستلم مطلوب',
'receiver_address_invalid' => 'عنوان المستلم غير صالح',
'receiver_address_too_long' => 'عنوان المستلم طويل جدًا',

// شحنات
'shipment_request_updated_successfully' => 'تم تحديث طلب الشحن بنجاح',
'shipment_request_deleted_successfully' => 'تم حذف طلب الشحن بنجاح',
'shipment_request_fetched' => 'تم جلب تفاصيل طلب الشحن بنجاح',
'shipment_requests_fetched' => 'تم جلب طلبات الشحن بنجاح',

// الوثائق
'commercial_record_updated' => 'تم تحديث السجل التجاري بنجاح',
'document_updated' => 'تم تحديث المستند بنجاح',

// المصادقة
'unauthorized' => 'غير مصرح',
'unauthorized_access' => 'وصول غير مصرح به',

// العناوين
'address_not_found' => 'العنوان غير موجود',
'address_fetched_successfully' => 'تم جلب تفاصيل العنوان بنجاح',
'address_fetch_failed' => 'فشل في جلب تفاصيل العنوان',

// أخطاء التحقق
'verification_message' => 'رسالة التحقق',
'email_not_found' => 'لا يمكننا العثور على مستخدم بهذا البريد الإلكتروني',
'factory_and_account_verification_required' => 'التحقق من المصنع والحساب مطلوب لاستخدام هذه الميزة',
'factory_verification_completed' => 'تم الانتهاء من عملية التحقق من المصنع بنجاح',
'factory_verification_in_progress' => 'عملية التحقق من المصنع قيد التنفيذ',
'cannot_perform_action_unverified' => 'لا يمكن تنفيذ هذا الإجراء على مصنع غير متحقق منه',

// رسائل الموظفين
'factory_verification_required_for_employee_management' => 'يجب التحقق من المصنع لإدارة الموظفين',
'factory_verification_required_for_shipping' => 'يجب التحقق من المصنع لإنشاء طلبات الشحن',

// رسائل أخرى
'factory_verification_instructions' => 'لإكمال عملية التحقق، يرجى تحميل السجل التجاري للمصنع الخاص بك',
'factory_verification_waiting' => 'تم استلام طلب التحقق وهو قيد المراجعة حاليًا',
'factory_verification_rejection_reason' => 'سبب رفض التحقق من المصنع',
    // Validation - Recipient Details
    'receiver_name_required' => 'اسم المستلم مطلوب',
    'receiver_phone_required' => 'رقم هاتف المستلم مطلوب',
    'receiver_national_id_required' => 'الرقم الوطني للمستلم مطلوب',
    'receiver_city_required' => 'مدينة المستلم مطلوبة',
    'receiver_city_invalid' => 'مدينة المستلم غير صالحة',
    'receiver_latitude_required' => 'خط العرض لموقع المستلم مطلوب',
    'receiver_longitude_required' => 'خط الطول لموقع المستلم مطلوب',
    'receiver_name_invalid' => 'اسم المستلم غير صالح',
    'receiver_phone_invalid' => 'رقم هاتف المستلم غير صالح',
    'receiver_national_id_invalid' => 'الرقم الوطني للمستلم غير صالح',
    'receiver_latitude_invalid' => 'خط العرض لموقع المستلم غير صالح',
    'receiver_longitude_invalid' => 'خط الطول لموقع المستلم غير صالح',
    
    // Validation - Shipment Items
    'shipments_must_be_array' => 'الشحنات يجب أن تكون على شكل مصفوفة',
    'shipments_at_least_one' => 'يجب إضافة شحنة واحدة على الأقل',
    'shipment_name_required' => 'اسم الشحنة مطلوب',
    'shipment_category_required' => 'تصنيف الشحنة مطلوب',
    'shipment_category_invalid' => 'تصنيف الشحنة غير صالح',
    'shipment_fragile_status_required' => 'حالة القابلية للكسر مطلوبة',
    'shipment_fragile_status_invalid' => 'قيمة حالة القابلية للكسر غير صالحة',
    'shipment_item_not_found' => 'عنصر الشحنة غير موجود',
    'shipment_image_must_be_file' => 'يجب أن تكون صورة الشحنة ملفًا صالحًا.',
    'shipment_image_format_invalid' => 'صيغة صورة الشحنة غير صالحة. الصيغ المقبولة هي: jpg، jpeg، png.',
    'shipment_image_size_exceeded' => 'حجم صورة الشحنة يتجاوز الحد المسموح به (5 ميجابايت).',
    'shipment_image_failed_upload' => 'فشل في تحميل صورة الشحنة. يرجى المحاولة مرة أخرى.',
    'shipment_description_too_long' => 'وصف الشحنة طويل جدًا. الحد الأقصى هو 500 حرف.',
    
    // Validation - Customs Document
    'customs_document_must_be_file' => 'يجب أن تكون وثيقة الجمارك ملفًا صالحًا.',
    'customs_document_size_exceeded' => 'حجم وثيقة الجمارك يتجاوز الحد المسموح به (5 ميجابايت).',
    'customs_document_failed_upload' => 'فشل في تحميل وثيقة الجمارك. يرجى المحاولة مرة أخرى.',
    
    // Validation - Address
    'city_required' => 'المدينة مطلوبة',
    'city_must_be_numeric' => 'معرف المدينة يجب أن يكون رقماً',
    'city_not_exists' => 'المدينة المحددة غير موجودة',
    'latitude_required' => 'خط العرض مطلوب',
    'latitude_must_be_numeric' => 'خط العرض يجب أن يكون رقماً',
    'longitude_required' => 'خط الطول مطلوب',
    'longitude_must_be_numeric' => 'خط الطول يجب أن يكون رقماً',
    'address_required' => 'العنوان مطلوب',
    'address_must_be_string' => 'العنوان يجب أن يكون نصاً',
    'address_too_long' => 'العنوان لا يمكن أن يتجاوز 255 حرف',
    'is_main_must_be_boolean' => 'قيمة العنوان الرئيسي يجب أن تكون صحيحة أو خاطئة',
    
    // Validation - Password Change
    'old_password_required' => 'كلمة المرور الحالية مطلوبة',
    'old_password_must_be_string' => 'كلمة المرور الحالية يجب أن تكون نصاً',
    'new_password_required' => 'كلمة المرور الجديدة مطلوبة',
    'new_password_must_be_string' => 'كلمة المرور الجديدة يجب أن تكون نصاً',
    'new_password_min_length' => 'يجب أن تتكون كلمة المرور الجديدة من 8 أحرف على الأقل',
    'new_password_confirmation_mismatch' => 'تأكيد كلمة المرور الجديدة غير متطابق',
    'new_password_must_be_different' => 'يجب أن تكون كلمة المرور الجديدة مختلفة عن كلمة المرور الحالية',
    'password_confirmation_mismatch' => 'تأكيد كلمة المرور غير متطابق.',
    'first_name_string' => 'الاسم الأول يجب أن يكون نصًا',
    'last_name_string' => 'الاسم الأخير يجب أن يكون نصًا',
    'phone_regex' => 'رقم الهاتف غير صالح، يجب أن يكون رقم سوري',
    'phone_unique' => 'رقم الهاتف مستخدم بالفعل',
    'email_invalid' => 'البريد الإلكتروني غير صالح',
    'email_unique' => 'البريد الإلكتروني مستخدم بالفعل',
    'factory_name_string' => 'اسم المصنع يجب أن يكون نصًا',
    'address_string' => 'العنوان يجب أن يكون نصًا',
    // General Messages
    'no_permission' => 'ليس لديك صلاحية للقيام بهذا الإجراء',
    'item_not_found' => 'العنصر غير موجود',
    'offers_exist' => 'لا يمكن تعديل أو حذف طلب الشحن لأنه يحتوي على عروض',
    
    // Cities
    'cities_fetched_successfully' => 'تم جلب المدن بنجاح',
    'failed_to_fetch_cities' => 'فشل في جلب المدن',

    
    // Document Service Success Messages
    'document_details' => 'تم جلب تفاصيل المستند بنجاح',
    

    
    // Admin Error Types
    'admin_creation_error' => 'خطأ في إنشاء المسؤول',
    'admins_fetch_error' => 'خطأ في جلب المسؤولين',
    'admin_status_toggle_error' => 'خطأ في تحديث حالة المسؤول',
    'admin_deletion_error' => 'خطأ في حذف المسؤول',
    'login_error' => 'خطأ في تسجيل الدخول',
    'logout_error' => 'خطأ في تسجيل الخروج',
    // Address retrieval
'commercial_register_updated' => 'تم تحديث السجل التجاري بنجاح',
'wait_for_verification' => 'تم رفع السجل التجاري وحسابك قيد المراجعة من قبل الإدارة',

'user_name_unique' => 'اسم المستخدم مستخدم بالفعل',
'password_min' => 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل',
'password_confirmed' => 'تأكيد كلمة المرور غير متطابق',
'phone_invalid' => 'رقم الهاتف غير صالح، يجب أن يكون رقم سوري',

'factory_public_details_fetched' => 'تم جلب تفاصيل المصنع بنجاح',
'factory_public_details_fetch_failed' => 'فشل جلب تفاصيل المصنع',
'factories_list_fetched' => 'تم جلب قائمة المصانع بنجاح',
'factories_list_fetch_failed' => 'فشل جلب قائمة المصانع',

'commercial_record_mimes' => 'يجب أن يكون السجل التجاري بصيغة jpg أو jpeg أو png أو pdf',
'commercial_record_max' => 'يجب ألا يتجاوز حجم السجل التجاري 5 ميجابايت',
];