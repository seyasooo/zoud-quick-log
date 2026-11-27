(function () {
  'use strict';
  var base = String((window.QUICK_LOG_CONFIG || {}).apiBaseUrl || '').replace(/\/$/, '');
  var valid = false;
  try { valid = new URL(base).protocol === 'https:'; } catch (_) {}
  var key = 'zoud_independent_server_session';
  var token = '';
  try { token = sessionStorage.getItem(key) || ''; } catch (_) {}
  var auth = null, starting;
  function remember(value) {
    token = value;
    try { if (value) sessionStorage.setItem(key, value); else sessionStorage.removeItem(key); } catch (_) {}
  }
  function domReady() {
    return document.readyState === 'loading' ? new Promise(function(resolve) { document.addEventListener('DOMContentLoaded', resolve, {once:true}); }) : Promise.resolve();
  }
  function panel() {
    var p = document.createElement('section');
    p.id = 'quicklog-signin';
    p.style.cssText='position:fixed;inset:0;z-index:2147483647;background:#f7f4fb;display:grid;place-items:center;padding:24px;overflow:auto;font:16px/1.6 system-ui;color:#261c37';
    p.innerHTML='<div style="max-width:480px;width:100%;box-sizing:border-box;background:white;border:1px solid #e4dced;border-radius:20px;padding:32px"><h1 style="color:#7043a2">Zoud Quick Log</h1><p>Independent administrator access</p><form><label for="ql-email">Email</label><input id="ql-email" type="email" autocomplete="username" required style="display:block;box-sizing:border-box;width:100%;padding:12px;margin:6px 0 16px;border:1px solid #bfb3cd;border-radius:8px"><label for="ql-password">Password</label><input id="ql-password" type="password" autocomplete="current-password" required maxlength="72" style="display:block;box-sizing:border-box;width:100%;padding:12px;margin:6px 0 16px;border:1px solid #bfb3cd;border-radius:8px"><p role="alert" id="ql-error" style="color:#a12036"></p><button type="submit" style="padding:12px 24px;background:#7043a2;color:white;border:0;border-radius:9px;font:inherit;cursor:pointer">Sign in</button></form><p style="font-size:13px;color:#6f647a">Use the administrator password you created for this independent copy.</p></div>';
    document.body.appendChild(p);
    return p;
  }
  async function api(path, options) {
    var next = Object.assign({}, options || {});
    var headers = new Headers(next.headers || {});
    headers.delete('Authorization');
    if (token) headers.set('X-QuickLog-Session', token);
    next.headers=headers; next.credentials='omit'; next.cache='no-store';
    return window.fetch(base+'/'+path,next);
  }
  async function start() {
    if (starting) return starting;
    starting = (async function() {
      await domReady();
      if (!valid) { var off=panel(); off.querySelector('div').innerHTML='<h1>Zoud Quick Log</h1><p>Independent copy — setup in progress</p><p>The secure database connection is not configured yet.</p>'; return new Promise(function(){}); }
      if (token) {
        try { var check=await api('me'); if(check.ok) { auth=await check.json(); return auth; } } catch (_) {}
        remember('');
      }
      return new Promise(function(resolve) {
        var p=panel(), form=p.querySelector('form'), button=p.querySelector('button'), error=p.querySelector('[role="alert"]');
        form.addEventListener('submit',async function(e) {
          e.preventDefault(); button.disabled=true; button.textContent='Signing in…'; error.textContent='';
          try {
            var response=await api('login',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:p.querySelector('#ql-email').value.trim(),password:p.querySelector('#ql-password').value})});
            var data=await response.json();
            if(!response.ok) throw new Error(data.error || 'Sign-in failed');
            if(typeof data.session!=='string' || !/^[a-f0-9]{64}$/.test(data.session)) throw new Error('Unexpected sign-in response');
            remember(data.session); auth={role:data.role,expires:data.expires};
            p.querySelector('#ql-password').value=''; p.remove(); resolve(auth);
          } catch(e) { error.textContent=e.message==='Failed to fetch' ? 'Cannot reach the secure connection. Please try again.' : e.message; }
          finally { button.disabled=false; button.textContent='Sign in'; }
        });
      });
    })();
    return starting;
  }
  window.QuickLogConnection={
    ready:valid, start:start, user:function(){return auth;},
    logout:async function(){try{await api('logout',{method:'POST'});}finally{remember('');location.reload();}},
    fetch:async function(url,options){
      if(!valid || !auth) throw new Error('Sign-in required.');
      if(typeof url!=='string' || url.indexOf('quicklog-api:/independent/')!==0) throw new Error('Unexpected database destination blocked.');
      var response=await api(url.slice('quicklog-api:/independent/'.length),options);
      if(response.status===401){remember('');location.reload();throw new Error('Your session expired. Please sign in again.');}
      return response;
    }
  };
  if(!valid) start();
})();
