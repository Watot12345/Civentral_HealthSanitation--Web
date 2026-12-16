/**
 * assets/js/supabase-config.js
 * Hybrid Real-Time Client for Civentral ERP
 * Combines Supabase Realtime Broadcast with an authenticated PHP Delta-Sync
 * fallback (works even under strict anon RLS) and modal-safe UI auto-refresh.
 */

(function(window, document) {
    'use strict';

    const SUPABASE_URL = window.SESSION_CONFIG?.supabaseUrl || '';
    const SUPABASE_KEY = window.SESSION_CONFIG?.supabaseKey || '';
    const DELTA_SYNC_INTERVAL_MS = 15000;

    // Track pending module updates while a user has a modal/form open
    const pendingRealtimeModules = new Map();
    let lastSyncTimestamp = new Date().toISOString();
    let deltaPollTimer = null;
    let modalFlushTimer = null;
    let lastUnreadCount = null;

    function capitalize(s) {
        if (!s) return '';
        return s.charAt(0).toUpperCase() + s.slice(1);
    }

    function resolveAppBaseUrl() {
        if (typeof window.APP_BASE_URL === 'string' && window.APP_BASE_URL !== '') {
            return window.APP_BASE_URL.replace(/\/+$/, '');
        }
        const path = window.location.pathname || '';
        const match = path.match(/^(.*?)\/(?:pages|modules|management|includes)\//);
        return match ? match[1] : '';
    }

    /**
     * Detect whether any modal or dialog with active user interaction is currently open.
     * Prevents auto-refresh from wiping unsaved form input.
     */
    function isAnyModalOpen() {
        const selectors = [
            '[role="dialog"]:not(.hidden)',
            '.modal:not(.hidden)',
            '[id$="Modal"]:not(.hidden)',
            '[id*="modal"]:not(.hidden)'
        ];
        try {
            const candidates = document.querySelectorAll(selectors.join(','));
            for (const el of candidates) {
                if (!el || el.classList.contains('hidden')) continue;
                const style = window.getComputedStyle(el);
                if (style.display !== 'none' && style.visibility !== 'hidden' && parseFloat(style.opacity || '1') > 0) {
                    return true;
                }
            }
        } catch (e) {
            // Ignore selector errors in constrained environments
        }
        return false;
    }

    function updateNotificationBellBadge(unreadCount) {
        if (typeof unreadCount !== 'number' || Number.isNaN(unreadCount)) return;
        const badgeSelectors = ['#notifBadge', '#notificationBadge', '[data-notification-badge]'];
        badgeSelectors.forEach((sel) => {
            const el = document.querySelector(sel);
            if (!el) return;
            if (unreadCount > 0) {
                el.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });
        if (lastUnreadCount !== null && unreadCount > lastUnreadCount && typeof window.refreshNotifications === 'function') {
            try {
                window.refreshNotifications();
            } catch (e) {}
        }
        lastUnreadCount = unreadCount;
    }

    function emitModuleUpdate(moduleName, detail) {
        const payload = { module: moduleName, ...(detail || {}) };
        window.dispatchEvent(new CustomEvent('civentral:moduleUpdated', { detail: payload }));
        window.dispatchEvent(new CustomEvent('realtimeUpdate', { detail: payload }));
        if (moduleName) {
            window.dispatchEvent(new CustomEvent('sanitation' + capitalize(moduleName) + 'Updated', { detail: payload }));
        }
    }

    function notifySubtleUpdate(moduleName, detail) {
        const count = detail?.count || 1;
        const label = detail?.label || capitalize(moduleName || 'records');
        const fromCitizen = (detail?.citizen_app_count || 0) > 0;
        const msg = fromCitizen
            ? `${count} new Citizen App update(s) in ${label}.`
            : `${label} updated in real time.`;

        if (typeof window.showToast === 'function') {
            window.showToast(msg, 'info', 'Live Sync');
        } else if (window.toast && typeof window.toast.info === 'function') {
            window.toast.info(msg, { title: 'Live Sync', duration: 3500 });
        }
    }

    /**
     * Queue updates while a modal is open, or dispatch immediately when safe.
     */
    function scheduleSafeModuleRefresh(moduleName, detail, shouldToast = false) {
        if (!moduleName) return;

        if (isAnyModalOpen()) {
            const existing = pendingRealtimeModules.get(moduleName) || { count: 0, citizen_app_count: 0 };
            pendingRealtimeModules.set(moduleName, {
                ...detail,
                count: (existing.count || 0) + (detail?.count || 1),
                citizen_app_count: (existing.citizen_app_count || 0) + (detail?.citizen_app_count || 0),
                shouldToast: existing.shouldToast || shouldToast
            });
            startModalCloseWatcher();
            return;
        }

        emitModuleUpdate(moduleName, detail);
        if (shouldToast) {
            notifySubtleUpdate(moduleName, detail);
        }
    }

    function flushPendingRealtimeModules() {
        if (pendingRealtimeModules.size === 0 || isAnyModalOpen()) return;
        const entries = Array.from(pendingRealtimeModules.entries());
        pendingRealtimeModules.clear();
        stopModalCloseWatcher();

        entries.forEach(([moduleName, detail]) => {
            emitModuleUpdate(moduleName, detail);
            if (detail.shouldToast) {
                notifySubtleUpdate(moduleName, detail);
            }
        });
    }

    function startModalCloseWatcher() {
        if (modalFlushTimer !== null) return;
        modalFlushTimer = window.setInterval(() => {
            if (!isAnyModalOpen()) {
                flushPendingRealtimeModules();
            }
        }, 1000);
    }

    function stopModalCloseWatcher() {
        if (modalFlushTimer !== null) {
            window.clearInterval(modalFlushTimer);
            modalFlushTimer = null;
        }
    }

    // Authenticated PHP Delta-Sync fallback (catches Citizen App & staff DB changes even with strict anon RLS)
    async function pollAuthenticatedDeltaSync() {
        if (document.hidden) return;
        const base = resolveAppBaseUrl();
        const url = `${base}/api/realtime/sync.php?since=${encodeURIComponent(lastSyncTimestamp)}`;

        try {
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();
            if (!data || !data.success) return;

            if (data.server_time) {
                lastSyncTimestamp = data.server_time;
            }
            if (typeof data.unread_notifications === 'number') {
                updateNotificationBellBadge(data.unread_notifications);
            }
            if (data.changes && typeof data.changes === 'object') {
                Object.keys(data.changes).forEach((modKey) => {
                    const info = data.changes[modKey];
                    scheduleSafeModuleRefresh(modKey, { source: 'delta_sync', ...info }, true);
                });
            }
        } catch (e) {
            // Silent retry on next interval if offline
        }
    }

    function startAuthenticatedDeltaPoller() {
        if (deltaPollTimer !== null) return;
        deltaPollTimer = window.setInterval(pollAuthenticatedDeltaSync, DELTA_SYNC_INTERVAL_MS);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                pollAuthenticatedDeltaSync();
            }
        });
    }

    // Unified global broadcast helper (backwards-compatible with broadcastSanitationChange)
    window.broadcastModuleChange = function(module, payload = {}) {
        scheduleSafeModuleRefresh(module, { source: 'local_broadcast', ...payload }, false);

        if (window.civentralRealtimeHub && typeof window.civentralRealtimeHub.send === 'function') {
            try {
                window.civentralRealtimeHub.send({
                    type: 'broadcast',
                    event: 'module_update',
                    payload: { module, ...payload }
                });
            } catch (e) {
                console.warn('Supabase broadcast failed:', e);
            }
        }
    };

    window.broadcastSanitationChange = function(module, payload = {}) {
        window.broadcastModuleChange(module, payload);
        if (window.sanitationBroadcastChannel && typeof window.sanitationBroadcastChannel.send === 'function') {
            try {
                window.sanitationBroadcastChannel.send({
                    type: 'broadcast',
                    event: 'sanitation_update',
                    payload: { module, ...payload }
                });
            } catch (e) {
                console.warn('Supabase sanitation broadcast failed:', e);
            }
        }
    };

    // Expose modal-safe helpers for modules and tests
    window.CiventralRealtime = {
        isAnyModalOpen,
        scheduleSafeModuleRefresh,
        flushPendingRealtimeModules,
        pollNow: pollAuthenticatedDeltaSync
    };

    // Start authenticated PHP delta-sync poller on every logged-in ERP page
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startAuthenticatedDeltaPoller);
    } else {
        startAuthenticatedDeltaPoller();
    }

    // Skip Supabase WebSocket initialization if credentials or CDN library are unavailable
    if (!SUPABASE_URL || !SUPABASE_KEY) {
        console.warn('Supabase is not configured. Authenticated PHP delta-sync fallback active.');
        return;
    }
    if (!window.supabase || typeof window.supabase.createClient !== 'function') {
        console.warn('Supabase JS library is not loaded. Authenticated PHP delta-sync fallback active.');
        return;
    }

    try {
        const supabase = window.supabase.createClient(SUPABASE_URL, SUPABASE_KEY);
        window.supabaseClient = supabase;

        // 1. Unified 5-Module Broadcast Hub
        const hubChannel = supabase.channel('civentral_realtime_hub');
        window.civentralRealtimeHub = hubChannel;
        hubChannel
            .on('broadcast', { event: 'module_update' }, (msg) => {
                const data = msg.payload || {};
                if (data.module) {
                    scheduleSafeModuleRefresh(data.module, { source: 'supabase_broadcast', ...data }, true);
                }
            })
            .subscribe((status) => {
                if (status === 'SUBSCRIBED') {
                    console.log('Supabase Realtime connected for all 5 Civentral ERP modules');
                }
            });

        // 2. Legacy Sanitation Broadcast & CDC Channel (preserved for backwards compatibility)
        const sanitationChannel = supabase.channel('sanitation_realtime_hub');
        window.sanitationBroadcastChannel = sanitationChannel;

        sanitationChannel
            .on('broadcast', { event: 'sanitation_update' }, (msg) => {
                const data = msg.payload || {};
                if (data.module) {
                    scheduleSafeModuleRefresh(data.module, data, false);
                }
            })
            .on('postgres_changes', { event: '*', schema: 'public', table: 'inspections' }, (payload) => {
                scheduleSafeModuleRefresh('inspections', { payload }, false);
            })
            .on('postgres_changes', { event: '*', schema: 'public', table: 'permits' }, (payload) => {
                scheduleSafeModuleRefresh('permits', { payload }, false);
            })
            .subscribe();

        // 3. Generic Table Updates Channel (Full Legacy Compatibility)
        const legacyChannel = supabase.channel('table_updates');
        legacyChannel
            .on('broadcast', { event: 'crud_success' }, (payload) => {
                const detail = payload.payload || {};
                scheduleSafeModuleRefresh(detail.module || 'general', detail, false);
            })
            .on('broadcast', { event: 'crud_delete' }, (payload) => {
                const { tableBodyId, recordId } = payload.payload || {};
                if (window.CrudAjax && window.CrudAjax.deleteRow) {
                    window.CrudAjax.deleteRow(tableBodyId, recordId);
                }
                window.dispatchEvent(new CustomEvent('realtimeDelete', { detail: payload.payload }));
            })
            .subscribe();

        // Broadcast out on crudSuccess
        window.addEventListener('crudSuccess', (e) => {
            legacyChannel.send({
                type: 'broadcast',
                event: 'crud_success',
                payload: e.detail
            });
            if (e.detail?.module) {
                hubChannel.send({
                    type: 'broadcast',
                    event: 'module_update',
                    payload: e.detail
                });
                sanitationChannel.send({
                    type: 'broadcast',
                    event: 'sanitation_update',
                    payload: e.detail
                });
            }
        });

        // Broadcast out on crudDelete (preserves multi-user delete sync)
        window.addEventListener('crudDelete', (e) => {
            legacyChannel.send({
                type: 'broadcast',
                event: 'crud_delete',
                payload: e.detail
            });
        });
    } catch (err) {
        console.warn('Supabase Realtime initialization warning:', err);
    }
})(window, document);
