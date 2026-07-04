/* ============================================================
   TechLoft v2 — Global JavaScript
   ============================================================ */

(function() {
  'use strict';
  
  // ==================== PRELOADER ====================
  
  function hidePreloader() {
    const p = document.getElementById('preloader');
    if (p) p.classList.add('is-hidden');
  }
  
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => setTimeout(hidePreloader, 200));
  } else {
    setTimeout(hidePreloader, 200);
  }
  setTimeout(hidePreloader, 3000); // safety
  
  // ==================== SIDEBAR TOGGLE ====================
  
  window.TL = window.TL || {};
  
  window.TL.toggleSidebar = function() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!sidebar) return;
    const isOpen = sidebar.classList.toggle('is-open');
    if (overlay) overlay.classList.toggle('is-active', isOpen);
    document.body.style.overflow = isOpen ? 'hidden' : '';
  };
  
  window.TL.closeSidebar = function() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.remove('is-open');
    if (overlay) overlay.classList.remove('is-active');
    document.body.style.overflow = '';
  };
  
  // Close sidebar on nav link click (mobile)
  document.addEventListener('click', function(e) {
    const link = e.target.closest('.nav-item');
    if (link && window.innerWidth <= 900) {
      // Don't close if the click was on a disabled link
      if (!link.classList.contains('is-disabled')) {
        setTimeout(() => window.TL.closeSidebar(), 100);
      }
    }
  });
  
  // ==================== TOAST NOTIFICATIONS ====================
  
  let toastContainer = null;
  
  function getToastContainer() {
    if (!toastContainer) {
      toastContainer = document.createElement('div');
      toastContainer.className = 'toast-container';
      document.body.appendChild(toastContainer);
    }
    return toastContainer;
  }
  
  window.TL.toast = function(message, type = 'info', duration = 4000) {
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.innerHTML = `<div style="flex:1;">${message}</div>`;
    
    getToastContainer().appendChild(toast);
    
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(100%)';
      setTimeout(() => toast.remove(), 300);
    }, duration);
  };
  
  // Shortcuts
  window.TL.success = (msg) => window.TL.toast(msg, 'success');
  window.TL.error = (msg) => window.TL.toast(msg, 'danger');
  window.TL.warning = (msg) => window.TL.toast(msg, 'warning');
  window.TL.info = (msg) => window.TL.toast(msg, 'info');
  
  // ==================== COPY TO CLIPBOARD ====================
  
  window.TL.copyToClipboard = async function(text, successMsg = 'Copied to clipboard') {
    try {
      await navigator.clipboard.writeText(text);
      window.TL.success(successMsg);
      return true;
    } catch (err) {
      // Fallback for older browsers
      const textarea = document.createElement('textarea');
      textarea.value = text;
      textarea.style.position = 'fixed';
      textarea.style.left = '-9999px';
      document.body.appendChild(textarea);
      textarea.select();
      try {
        document.execCommand('copy');
        window.TL.success(successMsg);
        return true;
      } catch (e) {
        window.TL.error('Failed to copy');
        return false;
      } finally {
        textarea.remove();
      }
    }
  };
  
  // Auto-wire copy buttons: <button data-copy="text to copy">
  document.addEventListener('click', function(e) {
    const btn = e.target.closest('[data-copy]');
    if (btn) {
      e.preventDefault();
      const target = btn.dataset.copyTarget;
      let text = btn.dataset.copy;
      if (target) {
        const el = document.querySelector(target);
        if (el) text = el.value || el.textContent;
      }
      window.TL.copyToClipboard(text);
    }
  });
  
  // ==================== CONFIRM DIALOG ====================
  
  document.addEventListener('submit', function(e) {
    const form = e.target;
    const confirmMsg = form.dataset.confirm;
    if (confirmMsg && !confirm(confirmMsg)) {
      e.preventDefault();
    }
  });
  
  // ==================== FORM SUBMIT LOADING ====================
  
  document.addEventListener('submit', function(e) {
    const form = e.target;
    if (form.dataset.noLoading !== undefined) return;
    
    const btn = form.querySelector('button[type="submit"]:not([disabled])');
    if (btn) {
      btn.disabled = true;
      btn.dataset.originalText = btn.innerHTML;
      btn.innerHTML = '<span class="skeleton" style="width:16px;height:16px;border-radius:50%;margin-right:8px;display:inline-block;"></span>Processing...';
      
      // Re-enable after 30s as safety net
      setTimeout(() => {
        if (btn.disabled) {
          btn.disabled = false;
          btn.innerHTML = btn.dataset.originalText;
        }
      }, 30000);
    }
  });
  
})();