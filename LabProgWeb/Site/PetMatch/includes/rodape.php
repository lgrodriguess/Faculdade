<footer><div class="wrap"><p>PetMatch – adotar é um ato de amor. © 2026 · <a href="login.php" style="color:inherit">Área da ONG</a></p></div></footer>
<?php if (!empty($scripts)): ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<?= $scriptsAntes ?? '' ?>
<?php foreach ($scripts as $js): ?>
<script src="<?= e($js) ?>"></script>
<?php endforeach; ?>
<?php endif; ?>
</body>
</html>
