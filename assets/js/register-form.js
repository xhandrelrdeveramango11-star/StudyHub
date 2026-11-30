// Shows/hides the college and course fields. (The server checks everything again.)
// Also remembers what was typed while the person reads the rules, and restores it when they come back.
(function () {
  var form = document.getElementById('account-form');
  if (!form) return;
  var college = document.getElementById('is_college');
  var collegeRow = document.getElementById('college-row');
  var courseRow = document.getElementById('course-row');
  var otherRow = document.getElementById('course-other-row');
  var course = document.getElementById('course');
  function update() {
    var checked = form.querySelector('input[name=user_type]:checked');
    var type = checked ? checked.value : form.getAttribute('data-user-type');
    var isStudent = type === 'student';
    var isCollege = isStudent && college && college.checked;
    if (collegeRow) collegeRow.hidden = !isStudent;
    if (courseRow) courseRow.hidden = !isCollege;
    if (otherRow) otherRow.hidden = !(isCollege && course && course.value === 'Other');
  }
  form.addEventListener('change', update);

  var KEY = 'sh-register-draft';
  document.querySelectorAll('[data-save-form]').forEach(function (link) {
    link.addEventListener('click', function () {
      var d = {};
      form.querySelectorAll('input, select, textarea').forEach(function (el) {
        if (!el.name || el.type === 'password' || el.name === 'csrf' || el.name === 'agree') return;
        if (el.type === 'radio') { if (el.checked) d[el.name] = el.value; }
        else if (el.type === 'checkbox') d[el.name] = el.checked;
        else d[el.name] = el.value;
      });
      try { sessionStorage.setItem(KEY, JSON.stringify(d)); } catch (e) {}
    });
  });
  if (location.search.indexOf('agreed=1') !== -1) {
    try {
      var saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
      if (saved) {
        Object.keys(saved).forEach(function (name) {
          var els = form.querySelectorAll('[name="' + name + '"]');
          els.forEach(function (el) {
            if (el.type === 'radio') el.checked = (el.value === saved[name]);
            else if (el.type === 'checkbox') el.checked = !!saved[name];
            else el.value = saved[name];
          });
        });
        sessionStorage.removeItem(KEY);
      }
    } catch (e) {}
  }
  update();
})();
