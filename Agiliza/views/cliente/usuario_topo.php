<?php // Nome e foto do usuário no menu do topo. Espera $usuario com nome e foto_perfil_url. ?>
<span class="header-perfil-nome"><?= htmlspecialchars(nome_curto($usuario['nome'])) ?></span>
<img src="<?= htmlspecialchars(public_asset_url($usuario['foto_perfil_url'] ?? null)) ?>" alt="" class="header-perfil-foto">
