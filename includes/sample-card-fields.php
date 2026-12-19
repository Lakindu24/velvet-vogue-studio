<?php $sample = local_sample_card(); ?>
<fieldset class="sample-card-details" data-sample-card-details hidden disabled
    data-fixture-name="<?=e($sample['cardholder'])?>"
    data-fixture-number="<?=e($sample['number'])?>"
    data-fixture-expiry="<?=e(sprintf('%02d/%02d', $sample['expiry_month'], $sample['expiry_year'] % 100))?>"
    data-fixture-code="<?=e($sample['security_code'])?>">
    <legend>Sample card details</legend>
    <p class="small muted">Enter dummy card details or fill the form with the sample values. Use test data only.</p>
    <div class="form-stack">
        <label>Name on card
            <input data-sample-name autocomplete="off" placeholder="<?=e($sample['cardholder'])?>" maxlength="80" required>
        </label>
        <label>Card number
            <input data-sample-number inputmode="numeric" autocomplete="off" placeholder="<?=e(implode(' ', str_split($sample['number'], 4)))?>" maxlength="23" required>
        </label>
        <div class="form-grid">
            <label>Expiry (MM/YY)
                <input data-sample-expiry inputmode="numeric" autocomplete="off" placeholder="<?=e(sprintf('%02d/%02d', $sample['expiry_month'], $sample['expiry_year'] % 100))?>" maxlength="7" required>
            </label>
            <label>Security code
                <input data-sample-code inputmode="numeric" autocomplete="off" placeholder="<?=e($sample['security_code'])?>" maxlength="4" required>
            </label>
        </div>
        <button type="button" class="text-link" data-fill-sample-card>Fill sample card details</button>
        <p class="error-text small" data-sample-card-error role="alert" hidden></p>
    </div>
    <input type="hidden" name="sample_card_name">
    <input type="hidden" name="sample_card_brand">
    <input type="hidden" name="sample_card_last_four">
    <input type="hidden" name="sample_card_expiry">
</fieldset>
