<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Laravel\Passport\Token;

class SmartAuth
{
    /**
     * Handle an incoming request.
     * يتحقق من التوكن ويحدد المستخدم الصحيح بناءً على نوع الـ Model
     */
    public function handle(Request $request, Closure $next, string $expectedGuard): Response
    {
        // محاولة جلب التوكن من الـ request
        $token = $request->bearerToken();
        
        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - No access token provided',
                'error_type' => 'no_token'
            ], 401);
        }

        // إجبار Laravel على استخدام الـ guard المطلوب أولاً
        Auth::shouldUse($expectedGuard);
        
        // محاولة authentication مع الـ guard المطلوب أولاً
        try {
            if (Auth::guard($expectedGuard)->check()) {
                $user = Auth::guard($expectedGuard)->user();
                if ($user) {
                    // تأكد من أن المستخدم من النوع الصحيح
                    $expectedProviderKey = config("auth.guards.{$expectedGuard}.provider");
                    $expectedModel = config("auth.providers.{$expectedProviderKey}.model");
                    
                    if ($user instanceof $expectedModel) {
                        // التحقق من أن التوكن تم إنشاؤه للـ guard الصحيح
                        $currentToken = $user->token();
                        $tokenGuard = $this->getTokenGuard($currentToken);
                        if ($tokenGuard !== $expectedGuard) {
                            return response()->json([
                                'success' => false,
                                'message' => "Access denied - Token was created for {$tokenGuard} guard but attempting to access {$expectedGuard} endpoint",
                                'error_type' => 'wrong_token_guard',
                                'token_guard' => $tokenGuard,
                                'required_guard' => $expectedGuard
                            ], 403);
                        }
                        return $next($request);
                    }
                }
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
            Log::warning("Auth check failed for guard {$expectedGuard}: " . $e->getMessage());
        }
        
        // إذا فشل الـ guard المطلوب، تحقق من الـ guards الأخرى لإعطاء رسالة واضحة
        $guards = ['api', 'factory', 'shipping'];
        $authenticatedUser = null;
        $authenticatedGuard = null;
        
        foreach ($guards as $guard) {
            if ($guard === $expectedGuard) continue; // تم التحقق منه بالفعل
            
            try {
                if (Auth::guard($guard)->check()) {
                    $user = Auth::guard($guard)->user();
                    if ($user) {
                        $authenticatedUser = $user;
                        $authenticatedGuard = $guard;
                        break;
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }
        
        // إذا وُجد مستخدم بـ guard آخر
        if ($authenticatedUser) {
            $userGuard = $this->getUserGuardByModel($authenticatedUser);
            
            return response()->json([
                'success' => false,
                'message' => "Access denied - This endpoint requires {$expectedGuard} authentication, but you are authenticated as {$userGuard}",
                'error_type' => 'wrong_user_type',
                'authenticated_as' => $userGuard,
                'required_guard' => $expectedGuard,
                'user_model' => get_class($authenticatedUser),
            ], 403);
        }
        
        // إذا لم يتم العثور على أي مستخدم صحيح
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized - Invalid or expired token',
            'error_type' => 'invalid_token',
        ], 401);
    }
    
    /**
     * تحديد نوع الـ guard بناءً على الـ model
     */
    private function getUserGuardByModel($user): string
    {
        $modelClass = get_class($user);
        
        return match($modelClass) {
            'App\\Models\\User' => 'api',
            'App\\Models\\FactoryUser' => 'factory', 
            'App\\Models\\ShippingCompanyUser' => 'shipping',
            default => 'unknown'
        };
    }

    /**
     * Get the guard name that was used to create the token
     */
    private function getTokenGuard($token): string
    {
        if (!$token) {
            return 'unknown';
        }

        // Check the token name or client to determine the intended guard
        $tokenName = $token->name ?? '';
        
        if (str_contains($tokenName, 'AdminToken')) {
            return 'api';
        } elseif (str_contains($tokenName, 'FactoryUserToken')) {
            return 'factory';
        } elseif (str_contains($tokenName, 'shipping')) {
            return 'shipping';
        }

        // Default to checking the model type if token name is not conclusive
        $user = $token->user;
        if ($user) {
            return $this->getUserGuardByModel($user);
        }

        return 'unknown';
    }
}