</main>

<?php if (current_user()): ?>
<footer class="app-footer">
  <p>CKD Patient Diary is a self-tracking tool and does not provide medical advice, diagnosis, or treatment. Always follow guidance from your own care team, and set your targets and allowances with their input.</p>
</footer>
<?php endif; ?>

<script src="<?= u('/assets/js/app.js') ?>"></script>
<?php if (!empty($extraScripts)) foreach ($extraScripts as $src): ?>
<script src="<?= h($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
