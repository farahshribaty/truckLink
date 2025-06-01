<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Enums\FileType;
use App\Helpers\ResponseHelper;
use App\Models\FactoryFile;
use Closure;
use Illuminate\Http\Request;

class FactoryVerificationMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = auth('factory')->user();
        
        if (!$user) {
            return ResponseHelper::error(
                'messages.unauthorized',
                null,
                ['error_type' => 'unauthorized'],
                401
            );
        }
        
        if ($user->account_status !== AccountStatus::VERIFIED->value) {
            // الحصول على Commercial Records للمستخدم
            $commercialRecords = $this->getUserCommercialRecords($user->id);
            $accountStatus = AccountStatus::tryFrom($user->account_status);
            $statusLabel = $accountStatus ? $accountStatus->label() : 'Unknown';
            
            // تحديد الرسالة المناسبة
            $verificationMessage = $this->getVerificationMessage(
                false, // isVerified = false لأننا في الـ else condition
                $user->account_status === AccountStatus::PENDING->value, 
                $commercialRecords,
                $accountStatus
            );
            
            // ترجمة الرسالة قبل إرسالها
            $translatedVerificationMessage = __($verificationMessage);
            
            return ResponseHelper::error(
                $verificationMessage, // سيتم ترجمتها في ResponseHelper
                null,
                [
                    'error_type' => 'verification_required',
                    'account_status' => $user->account_status,
                    'account_status_label' => $statusLabel,
                    'verification_message' => $translatedVerificationMessage,
                    'has_commercial_records' => $commercialRecords->isNotEmpty(),
                    'commercial_records_count' => $commercialRecords->count(),
                    'is_pending' => $user->account_status === AccountStatus::PENDING->value,
                ],
                403
            );
        }
        
        return $next($request);
    }

    /**
     * Get user commercial records.
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function getUserCommercialRecords(int $userId)
    {
        return FactoryFile::where('factory_user_id', $userId)
            ->where('file_type', FileType::Commercial_Register->value)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get appropriate verification message based on user status and commercial records.
     *
     * @param bool $isVerified
     * @param bool $isPending
     * @param \Illuminate\Database\Eloquent\Collection $commercialRecords
     * @param AccountStatus|null $accountStatus
     * @return string
     */
    private function getVerificationMessage(bool $isVerified, bool $isPending, $commercialRecords, ?AccountStatus $accountStatus): string
    {
        if ($isVerified) {
            return 'messages.factory_verified';
        } elseif ($isPending && $commercialRecords->isNotEmpty()) {
            return 'messages.commercial_record_under_review';
        } elseif ($commercialRecords->isEmpty()) {
            return 'messages.upload_commercial_record_required';
        } else {
            return 'messages.account_status_' . strtolower($accountStatus ? $accountStatus->name : 'unknown');
        }
    }
}