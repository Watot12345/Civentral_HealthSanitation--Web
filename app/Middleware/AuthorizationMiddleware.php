<?php
// app/Middleware/AuthorizationMiddleware.php

namespace App\Middleware;

require_once __DIR__ . '/../../config/paths.php';

use App\Services\PermissionService;

class AuthorizationMiddleware
{
    /**
     * Policy check: returns true if permitted.
     */
    public static function can(string $slug): bool
    {
        return PermissionService::getInstance()->hasPermission($slug);
    }

    /**
     * Authorize execution for page or API route. Throws or redirects if unpermitted.
     */
    public static function authorize(string $slug, string $context = ''): void
    {
        $permService = PermissionService::getInstance();

        if (!$permService->hasPermission($slug)) {
            $permService->logUnauthorizedAttempt($slug, $context);

            if (session_status() === PHP_SESSION_NONE && !headers_sent() && PHP_SAPI !== 'cli') {
                @session_start();
            }

            // API json response if header or URI indicates API endpoint
            $uri = $_SERVER['REQUEST_URI'] ?? '';
            $isApi = str_contains($uri, '/api/') || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

            if ($isApi) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => "Forbidden: Missing required permission [{$slug}]",
                    'code'    => 403
                ]);
                exit;
            }

            $_SESSION['flash_error'] = 'Access Denied: You do not have permission to perform that action.';
            $targetUrl = site_url('pages/dashboard.php');
            if (!headers_sent()) {
                header('Location: ' . $targetUrl);
            } else {
                echo "<script>window.location.href = '" . htmlspecialchars($targetUrl, ENT_QUOTES) . "';</script>";
            }
            exit;
        }
    }

    /**
     * Resolve redirect target when department authorization fails.
     * Unauthenticated visitors go straight to login.php; authenticated users go to dashboard.
     */
    public static function resolveDepartmentFailureRedirect(bool $isLoggedIn): string
    {
        return $isLoggedIn ? site_url('pages/dashboard.php') : site_url('login.php');
    }

    /**
     * Authorize department access for module execution. Redirects or returns 401/403 if restricted.
     */
    public static function authorizeDepartment(string $moduleDepartment, string $context = ''): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent() && PHP_SAPI !== 'cli') {
            @session_start();
        }

        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $isApi = str_contains($uri, '/api/') || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));
        $isLoggedIn = !empty($_SESSION['logged_in']);

        if (!$isLoggedIn) {
            if ($isApi) {
                if (!headers_sent()) {
                    http_response_code(401);
                    header('Content-Type: application/json');
                }
                echo json_encode([
                    'success' => false,
                    'message' => 'Unauthorized: Please log in to continue.',
                    'code'    => 401
                ]);
                exit;
            }

            $targetUrl = self::resolveDepartmentFailureRedirect(false);
            if (!headers_sent()) {
                header('Location: ' . $targetUrl);
            } else {
                echo "<script>window.location.href = '" . htmlspecialchars($targetUrl, ENT_QUOTES) . "';</script>";
            }
            exit;
        }

        if (!\canAccessDepartment($moduleDepartment)) {
            $userDept = \getCurrentUserDepartment();

            if ($isApi) {
                if (!headers_sent()) {
                    http_response_code(403);
                    header('Content-Type: application/json');
                }
                echo json_encode([
                    'success' => false,
                    'message' => "Forbidden: Department access restricted. Your assigned department is '{$userDept}'.",
                    'code'    => 403
                ]);
                exit;
            }

            $_SESSION['flash_error'] = "Access Denied: You do not have access to the '{$moduleDepartment}' department modules. Your assigned department is '{$userDept}'.";
            $targetUrl = self::resolveDepartmentFailureRedirect(true);
            if (!headers_sent()) {
                header('Location: ' . $targetUrl);
            } else {
                echo "<script>window.location.href = '" . htmlspecialchars($targetUrl, ENT_QUOTES) . "';</script>";
            }
            exit;
        }
    }
}

