  </div><!-- .content -->
</main><!-- .main -->

<script>
/* Auto-dismiss flash */
document.querySelectorAll('.flash').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .5s,transform .5s';
    el.style.opacity = '0';
    el.style.transform = 'translateY(-8px)';
    setTimeout(() => el.remove(), 500);
  }, 4500);
});

/* Confirm-before-submit on data-confirm buttons */
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm || 'Are you sure?')) e.preventDefault();
  });
});

/* Color swatch picker */
document.querySelectorAll('.color-pick input[type=radio]').forEach(r => {
  r.addEventListener('change', function () {
    document.querySelectorAll('.color-swatch').forEach(s => s.classList.remove('selected'));
    this.closest('.color-swatch')?.classList.add('selected');
  });
});
</script>
</body>
</html>
