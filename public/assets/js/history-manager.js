/**
 * History Manager for native app-like back button behavior
 * - Login → Dashboard: replaceState (no login in history)
 * - Exam → Result: replaceState (result not in history)
 * - Dashboard → Landing: pushState (normal)
 * - Landing (/): back exits app
 */
(function () {
  'use strict';

  const isStudentPortal = window.location.pathname.startsWith('/student/');
  const isExamPage = window.location.pathname.includes('/exam/');
  const isResultPage = window.location.pathname.includes('/result');
  const isDashboard = window.location.pathname === '/student/dashboard';
  const isLanding = window.location.pathname === '/';
  const isLogin = window.location.pathname === '/login';
  const isAdminLogin = window.location.pathname === '/admin/login';

  // Store original pushState/replaceState
  const originalPushState = history.pushState;
  const originalReplaceState = history.replaceState;

  // Track navigation state
  let isInternalNavigation = false;
  let lastPath = window.location.pathname;

  // Override pushState to track navigation
  history.pushState = function (state, title, url) {
    if (!isInternalNavigation) {
      lastPath = window.location.pathname;
    }
    return originalPushState.apply(this, arguments);
  };

  history.replaceState = function (state, title, url) {
    if (!isInternalNavigation) {
      lastPath = window.location.pathname;
    }
    return originalReplaceState.apply(this, arguments);
  };

  // Clean history on specific pages
  function cleanHistory() {
    // On dashboard: replace login in history
    if (isDashboard && document.referrer.includes('/login')) {
      history.replaceState(null, '', '/student/dashboard');
    }

    // On result page: replace result with dashboard in history
    if (isResultPage) {
      history.replaceState(null, '', '/student/dashboard');
    }

    // On exam page: don't add exam to history (already handled by replaceState in controller)
    // On landing page: prevent back from going to previous page
    if (isLanding) {
      // Push a dummy state to prevent back from going to login/dashboard
      history.pushState({ landing: true }, '', '/');
    }
  }

  // Handle popstate (back button)
  window.addEventListener('popstate', (event) => {
    const currentPath = window.location.pathname;
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches;

    // In PWA standalone mode on landing page: exit app
    if (isLanding && event.state?.landing) {
      // Close tab/window (only works in PWA standalone)
      if (window.navigator.standalone || window.matchMedia('(display-mode: standalone)').matches) {
        window.close();
      }
      return;
    }

    // From result → dashboard (already handled by replaceState)
    // From dashboard → landing (allow normal back)
    // From exam → dashboard (handled by controller redirect)
    // From dashboard → landing (normal)
    // From landing → exit (handled by PWA)

    // If we're going back to login from dashboard, skip it
    if (currentPath === '/login' && lastPath === '/student/dashboard') {
      history.back(); // Skip login, go to landing
    }
  });

  // Initialize on load
  document.addEventListener('DOMContentLoaded', () => {
    cleanHistory();
  });

  // Handle login form submit: replace login with dashboard in history
  document.addEventListener('submit', (e) => {
    const form = e.target.closest('form');
    if (form && (form.action.includes('/login') || form.action.includes('/admin/login'))) {
      const submitter = e.submitter;
      if (submitter && submitter.type === 'submit') {
        // After successful login, replace login in history
        setTimeout(() => {
          if (window.location.pathname.startsWith('/student/') || window.location.pathname.startsWith('/admin/')) {
            history.replaceState(null, '', window.location.pathname);
          }
        }, 100);
      }
    }
  });

  // Handle exam finish: replace result with dashboard in history
  const originalFetch = window.fetch;
  window.fetch = function (...args) {
    const [url, options] = args;
    if (typeof url === 'string' && url.includes('/finish') && options?.method === 'POST') {
      return originalFetch.apply(this, arguments).then((response) => {
        response.clone().json().then((data) => {
          if (data.redirect && data.redirect.includes('/result')) {
            // Replace result with dashboard in history
            setTimeout(() => {
              history.replaceState(null, '', '/student/dashboard');
            }, 100);
          }
        }).catch(() => {});
        return response;
      });
    }
    return originalFetch.apply(this, arguments);
  };

})();