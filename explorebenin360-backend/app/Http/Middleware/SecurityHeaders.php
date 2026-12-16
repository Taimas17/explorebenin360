<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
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
        $response = $next($request);
        
        // Prevent MIME-type sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        
        // Prevent clickjacking
        $response->headers->set('X-Frame-Options', 'DENY');
        
        // Enable XSS protection (legacy but still useful)
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        
        // Control referrer information leakage
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        
        // Permissions policy (replace Feature-Policy)
        $response->headers->set('Permissions-Policy', 
            'geolocation=(), ' .
            'microphone=(), ' .
            'camera=(), ' .
            'payment=(), ' .
            'usb=(), ' .
            'magnetometer=(), ' .
            'gyroscope=(), ' .
            'accelerometer=()'
        );
        
        // HSTS in production only
        if (app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 
                'max-age=31536000; includeSubDomains; preload'
            );
        }
        
        // Content Security Policy
        $this->setContentSecurityPolicy($response, $request);
        
        return $response;
    }
    
    /**
     * Set Content Security Policy headers.
     *
     * @param  \Illuminate\Http\Response  $response
     * @param  \Illuminate\Http\Request  $request
     * @return void
     */
    protected function setContentSecurityPolicy($response, Request $request): void
    {
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://maps.googleapis.com https://www.googletagmanager.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "img-src 'self' data: blob: https://res.cloudinary.com https://maps.gstatic.com",
            "font-src 'self' https://fonts.gstatic.com",
            "connect-src 'self' https://res.cloudinary.com https://api.paystack.co https://api.stripe.com https://maps.googleapis.com",
            "frame-src 'self' https://www.youtube.com",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "upgrade-insecure-requests"
        ];
        
        // Add nonce for inline scripts in development
        if (app()->environment('local', 'testing')) {
            $nonce = base64_encode(random_bytes(16));
            $csp[1] .= " 'nonce-{$nonce}'";
            $response->headers->set('X-Content-Security-Policy-Nonce', $nonce);
        }
        
        $response->headers->set('Content-Security-Policy', implode('; ', $csp));
    }
}