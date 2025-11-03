<!doctype html><meta charset="utf-8">
<h3>SIP Calculator</h3>
<div>
  <input id="email" placeholder="email">
  <input id="password" placeholder="password" type="password">
  <button id="login">Login</button>
</div>
<form id="f">
  <input id="P" placeholder="Monthly Investment" type="number" value="10000">
  <input id="rate" placeholder="Return %" type="number" value="12">
  <input id="years" placeholder="Years" type="number" value="20">
  <label><input id="save" type="checkbox" checked> Save</label>
  <button>Calculate</button>
</form>
<pre id="out"></pre>
<script>
let token = null;
document.getElementById('login').onclick = async () => {
  const r = await fetch('/api/auth/login',{method:'POST',headers:{'Content-Type':'application/json'},
    body:JSON.stringify({email:email.value,password:password.value})});
  const j = await r.json(); token = j.token; alert('Logged in');
};
document.getElementById('f').onsubmit = async (e) => {
  e.preventDefault();
  const body = {monthly_investment:+P.value, expected_return_pct:+rate.value, years:+years.value, save:save.checked};
  const r = await fetch('/api/sip/calculate',{method:'POST',
    headers:{'Content-Type':'application/json', ...(token?{Authorization:'Bearer '+token}:{})},
    body:JSON.stringify(body)});
  document.getElementById('out').textContent = await r.text();
};
</script>
