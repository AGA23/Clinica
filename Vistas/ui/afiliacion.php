<label class="todo">Obra social o prepaga
    <select name="obra" <?= $alta?'':'required' ?>>
        <option value=""><?= $alta?'Sin afiliación · Particular':'Seleccioná una entidad' ?></option>
        <?php foreach ($catalogo as $o): if (!$o['activo']) continue; ?>
            <option value="<?= $o['id'] ?>" <?= ($anterior['id_obra_social']??null)===$o['id']?'selected':'' ?>><?= h($o['nombre']) ?></option>
        <?php endforeach ?>
    </select>
</label>
<label>Plan<select name="plan">
    <option value="">Sin plan</option>
    <?php foreach ($catalogo as $o): if (!$o['activo']) continue; foreach ($o['planes'] as $plan): if (!$plan['activo']) continue; ?>
    <option data-obra="<?= $o['id'] ?>" value="<?= $plan['id'] ?>" <?= ($anterior['id_plan']??null)===$plan['id']?'selected':'' ?>><?= h($plan['nombre_plan']) ?></option>
    <?php endforeach; endforeach ?>
</select></label>
<label>Número de afiliado<input name="afiliado" maxlength="50" value="<?= h($anterior['numero_afiliado']??'') ?>"></label>
<label>Vigente desde<input type="date" name="desde" value="<?= h($anterior['desde']??'') ?>"></label>
<label>Vigente hasta<input type="date" name="hasta" value="<?= h($anterior['hasta']??'') ?>"></label>
