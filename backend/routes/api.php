<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AutomationController;
use App\Http\Controllers\Api\ChannelController;
use App\Http\Controllers\Api\ClaimController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\CourierController;
use App\Http\Controllers\Api\CourierPortalController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
// ---------- Public ----------
Route::get('public/plans', [PublicController::class, 'plans']);
Route::post('public/contact', [PublicController::class, 'contact'])->middleware('throttle:10,1');
Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('auth/login', [AuthController::class, 'login']);
Route::post('auth/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:5,1');
Route::post('auth/reset-password', [AuthController::class, 'reset'])->middleware('throttle:5,1');

// ---------- Webhooks (signature vérifiée dans le contrôleur) ----------
Route::get('webhooks/whatsapp', [WebhookController::class, 'verify']);
Route::post('webhooks/whatsapp', [WebhookController::class, 'receive'])->middleware('throttle:600,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    // ---------- Administrateur SaaS ----------
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('stats', [AdminController::class, 'stats']);
        Route::get('businesses', [AdminController::class, 'businesses']);
        Route::put('businesses/{id}/status', [AdminController::class, 'setStatus']);
        Route::get('users', [AdminController::class, 'users']);
        Route::put('users/{id}/active', [AdminController::class, 'setUserActive']);
        Route::get('plans', [AdminController::class, 'plans']);
        Route::post('plans', [AdminController::class, 'savePlan']);
        Route::put('plans/{id}', [AdminController::class, 'savePlan']);
        Route::get('payments', [AdminController::class, 'payments']);
        Route::post('payments', [AdminController::class, 'recordPayment']);
        Route::put('payments/{id}', [AdminController::class, 'updatePayment']);
        Route::get('logs', [AdminController::class, 'logs']);
        Route::get('services', [AdminController::class, 'services']);
        Route::get('messages-overview', [AdminController::class, 'messagesOverview']);
        Route::get('subscriptions', [AdminController::class, 'subscriptions']);
        Route::get('subscriptions/{businessId}/history', [AdminController::class, 'subscriptionHistory']);
        Route::post('businesses/{businessId}/subscription-activation', [AdminController::class, 'manualSubscription']);
        Route::get('claims', [AdminController::class, 'claims']);
        Route::get('claims/{id}', [AdminController::class, 'claimShow']);
        Route::post('claims/{id}/messages', [AdminController::class, 'claimReply']);
        Route::put('claims/{id}/status', [AdminController::class, 'claimStatus']);
    });

    // ---------- Livreur ----------
    Route::prefix('courier')->middleware(['role:courier', 'business'])->group(function () {
        Route::get('stats', [CourierPortalController::class, 'stats']);
        Route::get('deliveries', [CourierPortalController::class, 'index']);
        Route::get('deliveries/{id}', [CourierPortalController::class, 'show']);
        Route::post('deliveries/{id}/start', [CourierPortalController::class, 'start']);
        Route::post('deliveries/{id}/deliver', [CourierPortalController::class, 'deliver'])->middleware('throttle:30,1');
        Route::post('deliveries/{id}/fail', [CourierPortalController::class, 'fail']);
    });

    // ---------- Vendeur (propriétaire / gestionnaire) ----------
    Route::middleware(['role:owner,manager', 'business'])->group(function () {
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/read/{id?}', [NotificationController::class, 'read']);
        Route::put('settings/account', [SettingsController::class, 'account']);
        Route::get('plans', [SubscriptionController::class, 'plans']);
        // Réclamations : accessibles même si l'abonnement est expiré (ex. problème de paiement)
        Route::middleware('perm:settings.manage')->group(function () {
            Route::get('claims', [ClaimController::class, 'index']);
            Route::get('claims/{id}', [ClaimController::class, 'show']);
            Route::post('claims', [ClaimController::class, 'store']);
            Route::post('claims/{id}/messages', [ClaimController::class, 'reply']);
        });

        Route::middleware('role:owner')->group(function () {
            Route::get('subscription', [SubscriptionController::class, 'current']);
            Route::post('subscription/checkout', [SubscriptionController::class, 'checkout']);
        });

        Route::middleware('subscribed')->group(function () {
            // Commandes
            Route::get('dashboard', [DashboardController::class, 'summary'])->middleware('perm:orders.view');
            Route::get('reports', [DashboardController::class, 'report'])->middleware(['perm:reports.view', 'feature:reports']);
            Route::get('orders', [OrderController::class, 'index'])->middleware('perm:orders.view');
            Route::get('orders/{id}', [OrderController::class, 'show'])->middleware('perm:orders.view');
            Route::middleware('perm:orders.manage')->group(function () {
                Route::post('orders', [OrderController::class, 'store']);
                Route::put('orders/{id}', [OrderController::class, 'update']);
                Route::post('orders/{id}/validate', [OrderController::class, 'validateOrder']);
                Route::post('orders/{id}/cancel', [OrderController::class, 'cancel']);
                Route::post('orders/{id}/ready', [OrderController::class, 'ready']);
                Route::post('orders/{id}/start-confirmation', [OrderController::class, 'startConfirmation'])->middleware('feature:confirmation');
            });
            Route::post('orders/{id}/assign', [OrderController::class, 'assign'])->middleware(['perm:deliveries.manage', 'feature:couriers']);

            // Clients & produits
            Route::get('customers', [CustomerController::class, 'index'])->middleware('perm:customers.manage|orders.manage');
            Route::get('customers/{id}', [CustomerController::class, 'show'])->middleware('perm:customers.manage|orders.manage');
            Route::middleware('perm:customers.manage')->group(function () {
                Route::post('customers', [CustomerController::class, 'store']);
                Route::put('customers/{id}', [CustomerController::class, 'update']);
                Route::delete('customers/{id}', [CustomerController::class, 'destroy']);
            });
            Route::get('products', [ProductController::class, 'index'])->middleware('perm:products.manage|orders.manage');
            Route::middleware('perm:products.manage')->group(function () {
                Route::post('products', [ProductController::class, 'store']);
                Route::get('products/{id}', [ProductController::class, 'show']);
                Route::post('products/{id}', [ProductController::class, 'update']); // POST (multipart) pour l'image
                Route::put('products/{id}', [ProductController::class, 'update']);
                Route::delete('products/{id}', [ProductController::class, 'destroy']);
            });

            // Livreurs & livraisons (offre Business+)
            Route::middleware('feature:couriers')->group(function () {
                Route::get('couriers', [CourierController::class, 'index'])->middleware('perm:couriers.manage|deliveries.manage');
                Route::get('couriers/incidents', [CourierController::class, 'incidents'])->middleware('perm:deliveries.manage');
                Route::get('couriers/assignable-orders', [CourierController::class, 'assignableOrders'])->middleware('perm:deliveries.manage');
                Route::get('couriers/{id}/deliveries', [CourierController::class, 'deliveries'])->middleware('perm:couriers.manage|deliveries.manage');
                Route::post('couriers', [CourierController::class, 'store'])->middleware('perm:couriers.manage');
                Route::put('couriers/{id}', [CourierController::class, 'update'])->middleware('perm:couriers.manage');
                Route::middleware('perm:deliveries.manage')->group(function () {
                    Route::get('deliveries', [DeliveryController::class, 'index']);
                    Route::get('deliveries/{id}', [DeliveryController::class, 'show']);
                    Route::post('deliveries/{id}/vendor-confirm', [DeliveryController::class, 'vendorConfirm']);
                    Route::post('deliveries/{id}/return', [DeliveryController::class, 'returnToVendor']);
                    Route::post('deliveries/{id}/resolve-incident', [DeliveryController::class, 'resolveIncident']);
                });
            });

            // Conversations & automatisations
            Route::middleware('perm:conversations.manage')->group(function () {
                Route::get('conversations', [ConversationController::class, 'index']);
                Route::get('conversations/{id}', [ConversationController::class, 'show']);
                Route::post('conversations/{id}/messages', [ConversationController::class, 'send']);
                Route::post('conversations/{id}/take-over', [ConversationController::class, 'takeOver']);
            });
            Route::middleware(['perm:automations.manage', 'feature:confirmation'])->group(function () {
                Route::get('automations', [AutomationController::class, 'index']);
                Route::get('automations/history', [AutomationController::class, 'history']);
                Route::put('automations/{id}', [AutomationController::class, 'update']);
            });

            // Paramètres
            Route::get('channels', [ChannelController::class, 'index'])->middleware('perm:settings.manage|automations.manage');
            Route::middleware('perm:settings.manage')->group(function () {
                Route::put('channels/whatsapp', [ChannelController::class, 'updateWhatsapp']);
                Route::put('settings/business', [SettingsController::class, 'business']);
                Route::match(['get', 'put'], 'settings/risk-rules', [SettingsController::class, 'riskRules']);
            });

            // Équipe (propriétaire, offre Équipe)
            Route::middleware(['role:owner', 'feature:team'])->group(function () {
                Route::get('team', [TeamController::class, 'index']);
                Route::post('team', [TeamController::class, 'store']);
                Route::put('team/{id}', [TeamController::class, 'update']);
            });
        });
    });
});
});
