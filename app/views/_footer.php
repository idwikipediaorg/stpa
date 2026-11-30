<?php if (!empty($user)): ?>
        </div>
        <footer class="page-footer"><span>Sistem Tiket Permohonan Administratif</span><span>STPA v1.0 · <?= e(date('Y')) ?></span></footer>
    </main>
</div>
<?php else: ?>
    </div>
    <footer class="page-footer"><span>Sistem Tiket Permohonan Administratif</span><span>STPA v1.0 · <?= e(date('Y')) ?></span></footer>
</main>
<?php endif; ?>
</body>
</html>