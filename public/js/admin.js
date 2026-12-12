// Small Markdown toolbar for the article editor
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-md]');
  if (!b) return;
  var ta = document.getElementById('body');
  var parts = b.getAttribute('data-md').replace(/\\n/g, '\n').split('|');
  var s = ta.selectionStart, en = ta.selectionEnd, sel = ta.value.slice(s, en);
  ta.value = ta.value.slice(0, s) + parts[0] + sel + parts[1] + ta.value.slice(en);
  ta.focus();
  ta.selectionStart = s + parts[0].length;
  ta.selectionEnd = s + parts[0].length + sel.length;
});
