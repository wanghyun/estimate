// 역할:
// estimate 프론트 전체 공통 설정 + 공통 유틸
window.APP_VERSION = "20260317-10";
window.APP_CONFIG = window.APP_CONFIG || {
  APPS_SCRIPT_URL: 'https://script.google.com/macros/s/AKfycbzd2TXcSzYTzXryOCAS2_KSN5FUCJJxuVp-pQw0aHgixCy_onYvmTUVv_hD-2lF1dE5/exec',
  SITE_NAME: '외주 견적 자동화 시스템',
  SITE_BASE_URL: 'https://academ.co.kr/estimate/',
  ADMIN_KEY_STORAGE_NAME: 'HB_ADMIN_KEY'
};

window.APP_UTILS = window.APP_UTILS || (function () {
  function siteBaseUrl() {
    var base = (window.APP_CONFIG && window.APP_CONFIG.SITE_BASE_URL) || (window.location.origin + '/estimate/');
    return /\/$/.test(base) ? base : (base + '/');
  }

  function getParam(name) {
    var params = new URLSearchParams(window.location.search);
    return params.get(name) || '';
  }

  function jsonp(url) {
    return new Promise(function (resolve, reject) {
      var callbackName = '__jsonp_cb_' + Date.now() + '_' + Math.floor(Math.random() * 100000);
      var sep = url.indexOf('?') > -1 ? '&' : '?';
      var script = document.createElement('script');
      var timer = null;

      window[callbackName] = function (data) {
        cleanup();
        resolve(data);
      };

      function cleanup() {
        if (timer) clearTimeout(timer);
        if (script.parentNode) script.parentNode.removeChild(script);
        try { delete window[callbackName]; } catch (e) { window[callbackName] = undefined; }
      }

      script.onerror = function () {
        cleanup();
        reject(new Error('JSONP 요청 실패'));
      };

      timer = setTimeout(function () {
        cleanup();
        reject(new Error('JSONP 응답 시간 초과'));
      }, 15000);

      script.src = url + sep + 'callback=' + encodeURIComponent(callbackName);
      document.body.appendChild(script);
    });
  }

  function ensureHiddenField(form, name, value) {
    var input = form.querySelector('input[name="' + name + '"]');
    if (!input) {
      input = document.createElement('input');
      input.type = 'hidden';
      input.name = name;
      form.appendChild(input);
    }
    input.value = value;
    return input;
  }

  function configurePostForm(form, nextPage) {
    if (!form) return;
    form.action = (window.APP_CONFIG && window.APP_CONFIG.APPS_SCRIPT_URL) || '';
    if (nextPage) {
      ensureHiddenField(form, '_next', siteBaseUrl() + nextPage);
    }
  }

  function generateId(prefix) {
    var now = new Date();
    var yyyy = now.getFullYear();
    var mm = String(now.getMonth() + 1).padStart(2, '0');
    var dd = String(now.getDate()).padStart(2, '0');
    var rand = Math.random().toString(16).slice(2, 10).toUpperCase();
    return prefix + '-' + yyyy + mm + dd + '-' + rand;
  }

  function submitViaHiddenFrame(form, redirectUrl) {
    return new Promise(function (resolve, reject) {
      if (!form || !form.action) {
        reject(new Error('전송 설정이 없습니다.'));
        return;
      }

      var frameName = 'gas_hidden_frame_' + Date.now();
      var iframe = document.createElement('iframe');
      iframe.name = frameName;
      iframe.style.display = 'none';
      document.body.appendChild(iframe);

      var oldTarget = form.target;
      var redirected = false;
      var fallbackTimer = null;

      function finalize() {
        if (redirected) return;
        redirected = true;
        try { form.target = oldTarget || ''; } catch (e) {}
        setTimeout(function () {
          if (iframe.parentNode) iframe.parentNode.removeChild(iframe);
        }, 1500);
        window.location.href = redirectUrl;
        resolve();
      }

      iframe.addEventListener('load', function () {
        if (!redirected) {
          clearTimeout(fallbackTimer);
          finalize();
        }
      }, { once: true });

      fallbackTimer = setTimeout(finalize, 3500);

      form.target = frameName;
      form.submit();
    });
  }

  return {
    siteBaseUrl: siteBaseUrl,
    getParam: getParam,
    jsonp: jsonp,
    ensureHiddenField: ensureHiddenField,
    configurePostForm: configurePostForm,
    generateId: generateId,
    submitViaHiddenFrame: submitViaHiddenFrame
  };
})();
window.APP_LOAD = {
  js: function (src) {
    const s = document.createElement("script");
    s.src = src + "?v=" + window.APP_VERSION;
    document.head.appendChild(s);
  },
  css: function (href) {
    const l = document.createElement("link");
    l.rel = "stylesheet";
    l.href = href + "?v=" + window.APP_VERSION;
    document.head.appendChild(l);
  }
};
