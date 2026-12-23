@extends('layouts.admin')

@section('content')
@php
    $announcementItems = old('announcement_items', $store->announcement_items ?? []);
    $announcementTexts = collect($announcementItems)->pluck('text')->values();
    $selectedReservationDays = old('reservation_available_days', $store->reservation_available_days ?? []);
    $selectedColorVariantDisplay = old('color_variant_display', $store->colorVariantDisplay());
    $selectedColorVariantDisplay = array_key_exists($selectedColorVariantDisplay, \App\Models\Store::colorVariantDisplayOptions())
        ? $selectedColorVariantDisplay
        : \App\Models\Store::COLOR_VARIANT_DISPLAY_SWATCH;
    $showSizeFilter = (bool) old('show_fashion_size_filter', $store->showsSizeFilter());
    $globalDiscountEnabled = (bool) old('global_discount_enabled', $store->global_discount_enabled ?? false);
    $globalDiscountType = old('global_discount_type', $store->global_discount_type ?: 'percentage');
    $globalDiscountValue = old('global_discount_value', $store->global_discount_value);
    $globalDiscountLabel = old('global_discount_label', $store->global_discount_label ?: 'Oferta');
@endphp

<style>
    .catalog-settings-shell {
        width: min(100%, 1040px);
        max-width: 100%;
        margin: 0 auto;
        padding-bottom: 92px;
        overflow-x: clip;
        box-sizing: border-box;
    }

    .catalog-settings-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        margin: 0 0 24px;
    }

    .catalog-settings-title {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }

    .catalog-settings-back {
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        color: #006857;
        text-decoration: none;
        transition: transform .18s ease, background .18s ease;
    }

    .catalog-settings-back:hover {
        transform: translateX(-2px);
        background: #e9fff6;
    }

    .catalog-settings-back svg,
    .catalog-card-icon svg,
    .catalog-link-action svg,
    .catalog-social-icon svg,
    .catalog-upload-card svg,
    .catalog-url-card svg {
        width: 20px;
        height: 20px;
    }

    .catalog-settings-title h2 {
        margin: 0;
        color: #073241;
        font-size: clamp(26px, 3vw, 34px);
        letter-spacing: 0;
    }

    .catalog-settings-title p {
        margin: 4px 0 0;
        color: #0f766e;
        font-size: 14px;
        line-height: 1.45;
    }

    .catalog-plan-pill,
    .catalog-pro-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 24px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #8b7cff;
        color: #ffffff;
        font-size: 11px;
        font-weight: 900;
        letter-spacing: .02em;
        text-transform: uppercase;
    }

    .catalog-settings-form {
        display: grid;
        gap: 22px;
        min-width: 0;
        max-width: 100%;
    }

    .catalog-settings-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(300px, 360px);
        align-items: start;
        gap: 24px;
    }

    .catalog-live-preview {
        position: sticky;
        top: 16px;
        align-self: start;
        max-height: calc(100vh - 32px);
        overflow: auto;
        min-width: 0;
        padding: 16px;
        border: 1px solid #d9e4e7;
        border-radius: 18px;
        background: #f8fafc;
        box-shadow: 0 14px 34px rgba(15, 23, 42, .055);
        z-index: 3;
    }

    .catalog-live-preview-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }

    .catalog-live-preview-head strong { display: block; color: #073241; font-size: 15px; }
    .catalog-live-preview-head span { display: block; margin-top: 3px; color: #64748b; font-size: 12px; }
    .catalog-live-preview-frame { width: 100%; height: 610px; display: block; border: 1px solid #d9e4e7; border-radius: 14px; background: #fff; }
    .catalog-live-preview-actions { display: flex; justify-content: space-between; gap: 10px; margin-top: 12px; }
    .catalog-live-preview-actions a,
    .catalog-live-preview-actions button { min-height: 36px; padding: 8px 12px; border: 1px solid #d9e4e7; border-radius: 9px; background: #fff; color: #006857; font-size: 12px; font-weight: 800; text-decoration: none; cursor: pointer; }
    .catalog-preview-mobile-tabs { display: none; }

    .catalog-appearance-tools { display: grid; gap: 18px; }
    .catalog-appearance-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .catalog-appearance-toolbar p { margin: 0; color: #6b7a90; font-size: 13px; }
    .catalog-appearance-toolbar .catalog-link-action { white-space: nowrap; }
    .catalog-palette-trigger { display: flex; align-items: center; justify-content: space-between; gap: 14px; width: min(100%, 360px); min-height: 62px; padding: 9px 14px; border: 1px solid #cdd7e2; border-radius: 12px; background: #fff; color: #172033; cursor: pointer; text-align: left; }
    .catalog-palette-trigger:hover { border-color: #1edca7; }
    .catalog-palette-trigger .catalog-palette-swatches { flex: 1; }
    .catalog-palette-trigger-copy { display: grid; gap: 2px; min-width: 0; }
    .catalog-palette-trigger-copy strong { color: #172033; font-size: 13px; }
    .catalog-palette-trigger-copy span { color: #688092; font-size: 11px; }
    .catalog-palette-trigger svg { width: 18px; height: 18px; color: #688092; }
    .catalog-role-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; padding-top: 2px; }
    .catalog-role-item { display: grid; justify-items: center; gap: 8px; min-width: 0; color: #172033; font-size: 12px; font-weight: 700; text-align: center; }
    .catalog-role-grid .catalog-color-item { display: grid; grid-template-columns: 1fr; justify-items: center; gap: 8px; }
    .catalog-role-grid .catalog-color-item strong { margin: 0; }
    .catalog-role-item input, .catalog-role-swatch { width: 42px; height: 42px; padding: 0; border: 1px solid #cdd7e2; border-radius: 10px; background: #fff; box-sizing: border-box; }
    .catalog-role-item input[type="color"] { overflow: hidden; cursor: pointer; }
    .catalog-role-grid input[type="color"][disabled] { cursor: not-allowed; opacity: .75; }
    .catalog-role-swatch { display: block; }
    .catalog-font-grid--featured { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .catalog-font-option { min-height: 96px; text-align: left; }
    .catalog-font-option strong { display: block; font-size: 18px; line-height: 1.1; }
    .catalog-font-option span { display: block; margin-top: 8px; color: #688092; font-size: 12px; }
    .catalog-font-more { min-height: 96px; border: 1px solid #cdd7e2; border-radius: 12px; background: #fff; color: #006857; font-weight: 800; cursor: pointer; }
    .catalog-font-more:hover { border-color: #1edca7; }
    .catalog-appearance-modal[hidden] { display: none; }
    .catalog-appearance-modal { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 24px; background: rgba(7, 20, 47, .46); }
    .catalog-appearance-modal-card { width: min(640px, 100%); max-height: min(720px, calc(100vh - 48px)); overflow: hidden; border: 1px solid #d9e4e7; border-radius: 20px; background: #fff; box-shadow: 0 24px 70px rgba(7, 20, 47, .24); }
    .catalog-appearance-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 20px 24px 14px; }
    .catalog-appearance-modal-head h4 { margin: 0; color: #172033; font-size: 20px; }
    .catalog-appearance-modal-close { border: 0; background: transparent; color: #688092; font-size: 26px; line-height: 1; cursor: pointer; }
    .catalog-appearance-modal-body { max-height: 560px; overflow: auto; padding: 0 24px 20px; }
    .catalog-appearance-modal-body .catalog-palette-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .catalog-appearance-modal-body .catalog-font-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .catalog-appearance-modal-foot { padding: 12px 24px 18px; border-top: 1px solid #edf1f5; text-align: center; }
    .catalog-appearance-modal-cancel { border: 0; background: transparent; color: #006857; font-weight: 800; cursor: pointer; }
    .catalog-palette-trigger:focus-visible,
    .catalog-font-option:focus-visible,
    .catalog-font-more:focus-visible,
    .catalog-appearance-modal-close:focus-visible,
    .catalog-appearance-modal-cancel:focus-visible,
    .catalog-link-action:focus-visible { outline: 3px solid rgba(30, 220, 167, .35); outline-offset: 2px; }

    @media (min-width: 821px) {
        .catalog-live-preview {
            position: fixed;
            top: 92px;
            right: 24px;
            width: min(360px, calc(100vw - 300px));
            max-height: calc(100vh - 108px);
            box-sizing: border-box;
        }

        .catalog-live-preview-frame {
            height: min(610px, calc(100vh - 220px));
        }
    }

    .catalog-settings-card {
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
        padding: 24px;
        border: 1px solid #d9e4e7;
        border-radius: 18px;
        background: #ffffff;
        box-shadow: 0 14px 34px rgba(15, 23, 42, .055);
    }

    .catalog-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 22px;
    }

    .catalog-card-title {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 0;
    }

    .catalog-card-title > div {
        min-width: 0;
    }

    .catalog-card-icon,
    .catalog-social-icon {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        border-radius: 10px;
        background: #dffdec;
        color: #00a889;
    }

    .catalog-card-title h3 {
        margin: 0;
        color: #062f3e;
        font-size: 20px;
        line-height: 1.2;
    }

    .catalog-card-title p {
        margin: 4px 0 0;
        color: #6c9d9c;
        font-size: 13px;
        line-height: 1.45;
    }

    .catalog-settings-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .catalog-settings-grid--three {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .catalog-field {
        display: grid;
        gap: 8px;
        min-width: 0;
    }

    .catalog-field--full {
        grid-column: 1 / -1;
    }

    .catalog-field label,
    .catalog-field > span,
    .catalog-upload-label {
        color: #073241;
        font-size: 14px;
        font-weight: 800;
    }

    .catalog-field input,
    .catalog-field select,
    .catalog-field textarea,
    .catalog-url-card,
    .catalog-social-input {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        min-height: 50px;
        margin: 0;
        padding: 13px 16px;
        border: 1px solid #d6e2e7;
        border-radius: 14px;
        background: #ffffff;
        color: #102a43;
        font-size: 14px;
        box-shadow: none;
        transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
    }

    .catalog-field textarea {
        min-height: 118px;
        resize: vertical;
    }

    .catalog-field input:focus,
    .catalog-field select:focus,
    .catalog-field textarea:focus {
        border-color: #22e1a8;
        box-shadow: 0 0 0 4px rgba(34, 225, 168, .14);
        outline: none;
    }

    .catalog-field small,
    .catalog-help,
    .catalog-tip {
        color: #6c9d9c;
        font-size: 13px;
        line-height: 1.45;
    }

    .catalog-readonly {
        background: #f8fafb !important;
        color: #577177 !important;
    }

    .catalog-url-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto auto;
        gap: 12px;
        align-items: stretch;
        min-width: 0;
        max-width: 100%;
    }

    .catalog-url-card {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #f8fafb;
    }

    .catalog-url-card span {
        min-width: 0;
        overflow: hidden;
        color: #073241;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .catalog-copy-button,
    .catalog-visit-button,
    .catalog-link-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 50px;
        padding: 0 18px;
        border: 1px solid #d6e2e7;
        border-radius: 14px;
        background: #ffffff;
        color: #006857;
        font-weight: 900;
        text-decoration: none;
        cursor: pointer;
    }

    .catalog-copy-button {
        border-color: #006857;
        background: #006857;
        color: #ffffff;
    }

    .catalog-link-list {
        display: flex;
        flex-wrap: wrap;
        gap: 18px;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #edf2f4;
    }

    .catalog-link-action {
        min-height: auto;
        padding: 0;
        border: 0;
        background: transparent;
        color: #006857;
        font-size: 13px;
    }

    .catalog-link-action.is-muted {
        color: #8b7cff;
    }

    .catalog-media-layout {
        display: grid;
        grid-template-columns: minmax(170px, 220px) minmax(0, 1fr);
        gap: 22px;
        align-items: start;
    }

    .catalog-upload-group {
        display: grid;
        gap: 10px;
    }

    .catalog-upload-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }

    .catalog-upload-card {
        width: 78px;
        height: 78px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1.5px dashed #c9d4dc;
        border-radius: 999px;
        background: #fbfdff;
        color: #94a3b8;
        cursor: pointer;
        overflow: hidden;
        transition: border-color .18s ease, background .18s ease, transform .18s ease;
    }

    .catalog-upload-card:hover {
        transform: translateY(-1px);
        border-color: #22e1a8;
        background: #edfff8;
    }

    .catalog-upload-card--wide {
        width: 100%;
        max-width: 100%;
        min-height: 88px;
        border-radius: 16px;
    }

    .catalog-upload-card input[type="file"] {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        border: 0;
        opacity: 0;
        pointer-events: none;
    }

    .catalog-upload-preview {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .promo-modal-upload {
        display: grid;
        grid-template-columns: minmax(0, 220px) minmax(0, 1fr);
        gap: 16px;
        align-items: center;
    }

    .promo-modal-upload__preview,
    .promo-modal-upload__empty {
        width: 220px;
        aspect-ratio: 4 / 3;
        border: 1px solid #d8e2ec;
        border-radius: 10px;
        object-fit: cover;
        background: #f5f8fb;
    }

    .promo-modal-upload__empty {
        display: grid;
        place-items: center;
        padding: 16px;
        color: #66758a;
        font-size: 13px;
        text-align: center;
    }

    @media (max-width: 720px) {
        .promo-modal-upload {
            grid-template-columns: 1fr;
        }

        .promo-modal-upload__preview,
        .promo-modal-upload__empty {
            width: 100%;
            max-width: 320px;
        }
    }

    .catalog-ai-button {
        min-height: 44px;
        border-color: #22e1a8;
        color: #006857;
    }

    .catalog-text-count {
        justify-self: end;
        color: #8eb8b6;
        font-size: 12px;
    }

    .catalog-color-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .catalog-palette-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .catalog-palette-option {
        position: relative;
        display: grid;
        gap: 10px;
        min-height: 104px;
        padding: 14px;
        border: 1px solid #dce5ea;
        border-radius: 16px;
        background: #ffffff;
        color: #073241;
        cursor: pointer;
        text-align: left;
        transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }

    .catalog-palette-option:hover,
    .catalog-palette-option.is-selected {
        border-color: #22e1a8;
        box-shadow: 0 14px 34px rgba(0, 104, 87, .12);
        transform: translateY(-1px);
    }

    .catalog-palette-option.is-selected::after {
        content: "";
        position: absolute;
        top: 12px;
        right: 12px;
        width: 12px;
        height: 12px;
        border-radius: 999px;
        background: #22e1a8;
        box-shadow: 0 0 0 4px rgba(34, 225, 168, .16);
    }

    .catalog-palette-swatches {
        display: flex;
        gap: 6px;
    }

    .catalog-palette-swatch {
        width: 24px;
        height: 24px;
        border: 1px solid rgba(7, 50, 65, .12);
        border-radius: 999px;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .44);
    }

    .catalog-palette-option strong,
    .catalog-palette-option span {
        display: block;
    }

    .catalog-palette-option strong {
        font-size: 14px;
        line-height: 1.2;
    }

    .catalog-palette-option span {
        color: #6c9d9c;
        font-size: 12px;
        line-height: 1.35;
    }

    .fashion-preset-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    .fashion-preset-head {
        display: grid;
        gap: 3px;
        margin-bottom: 12px;
    }

    .fashion-preset-head strong,
    .fashion-preset-head span {
        display: block;
    }

    .fashion-preset-head strong {
        color: #073241;
        font-size: 14px;
    }

    .fashion-preset-head span {
        color: #6c9d9c;
        font-size: 12px;
        line-height: 1.35;
    }

    .fashion-preset-card {
        position: relative;
        display: grid;
        gap: 12px;
        min-height: 148px;
        padding: 16px;
        border: 1px solid #dce5ea;
        border-radius: 18px;
        background: #ffffff;
        color: #073241;
        cursor: pointer;
        text-align: left;
        transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }

    .fashion-preset-card:hover,
    .fashion-preset-card.is-selected {
        border-color: var(--vendly-brand);
        box-shadow: 0 16px 38px rgba(255, 107, 0, .14);
        transform: translateY(-1px);
    }

    .fashion-preset-card.is-selected::after {
        content: "";
        position: absolute;
        top: 14px;
        right: 14px;
        width: 12px;
        height: 12px;
        border-radius: 999px;
        background: var(--vendly-brand);
        box-shadow: 0 0 0 4px rgba(255, 107, 0, .16);
    }

    .fashion-preset-preview {
        display: grid;
        gap: 10px;
        padding: 14px;
        border-radius: 14px;
        border: 1px solid rgba(7, 50, 65, .08);
    }

    .fashion-preset-top {
        display: flex;
        gap: 7px;
        align-items: center;
    }

    .fashion-preset-dot {
        width: 18px;
        height: 18px;
        border-radius: 999px;
        border: 1px solid rgba(7, 50, 65, .12);
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .4);
    }

    .fashion-preset-line {
        width: 72%;
        height: 8px;
        border-radius: 999px;
        opacity: .7;
    }

    .fashion-preset-cta {
        width: 46%;
        height: 22px;
        border-radius: 999px;
    }

    .fashion-preset-name {
        display: grid;
        gap: 3px;
    }

    .fashion-preset-name strong,
    .fashion-preset-name span {
        display: block;
    }

    .fashion-preset-name strong {
        font-size: 14px;
        line-height: 1.2;
    }

    .fashion-preset-name span {
        color: #6c9d9c;
        font-size: 12px;
        line-height: 1.35;
    }

    .catalog-color-item {
        display: grid;
        grid-template-columns: 58px minmax(0, 1fr);
        gap: 12px;
        align-items: center;
        min-width: 0;
    }

    .catalog-color-swatch {
        width: 58px;
        height: 58px;
        padding: 0;
        border: 1px solid #d6e2e7;
        border-radius: 14px;
        background: #ffffff;
        cursor: pointer;
    }

    .catalog-color-item strong {
        display: block;
        color: #073241;
        font-size: 14px;
    }

    .catalog-color-item span {
        display: block;
        margin-top: 2px;
        color: #6c9d9c;
        font-size: 12px;
        line-height: 1.35;
    }

    .catalog-font-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .catalog-font-option {
        position: relative;
        min-height: 78px;
        padding: 16px;
        border: 2px solid #dce5ea;
        border-radius: 14px;
        background: #ffffff;
        color: #073241;
        cursor: pointer;
        text-align: left;
    }

    .catalog-font-option.is-selected {
        border-color: #22e1a8;
        background: #effff8;
    }

    .catalog-font-option.is-selected::after {
        content: "";
        position: absolute;
        top: 14px;
        right: 14px;
        width: 16px;
        height: 16px;
        border-radius: 999px;
        background: #22e1a8;
        box-shadow: inset 0 0 0 4px #ffffff;
    }

    .catalog-font-option strong {
        display: block;
        margin-bottom: 5px;
        font-size: 16px;
    }

    .catalog-font-option span {
        color: #6c9d9c;
        font-size: 12px;
    }

    .catalog-font-select {
        display: none;
    }

    .catalog-variant-display-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .catalog-variant-display-option {
        position: relative;
        display: grid;
        gap: 12px;
        min-height: 118px;
        padding: 16px;
        border: 2px solid #dce5ea;
        border-radius: 14px;
        background: #ffffff;
        color: #073241;
        cursor: pointer;
        text-align: left;
    }

    .catalog-variant-display-option input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .catalog-variant-display-option.is-selected,
    .catalog-variant-display-option:has(input:checked) {
        border-color: #22e1a8;
        background: #effff8;
    }

    .catalog-variant-display-option.is-selected::after,
    .catalog-variant-display-option:has(input:checked)::after {
        content: "";
        position: absolute;
        top: 14px;
        right: 14px;
        width: 16px;
        height: 16px;
        border-radius: 999px;
        background: #22e1a8;
        box-shadow: inset 0 0 0 4px #ffffff;
    }

    .catalog-variant-preview {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
        padding-right: 24px;
    }

    .catalog-variant-dot {
        width: 24px;
        height: 24px;
        border-radius: 999px;
        border: 1px solid rgba(7, 50, 65, .12);
        background: var(--preview-color, #d7dbe0);
        box-shadow: inset 0 0 0 2px #ffffff;
    }

    .catalog-variant-name {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 30px;
        padding: 0 12px;
        border: 1px solid #d7dbe0;
        border-radius: 999px;
        background: #ffffff;
        color: #151515;
        font-size: 12px;
        font-weight: 900;
    }

    .catalog-variant-display-option strong,
    .catalog-variant-display-option span {
        display: block;
    }

    .catalog-variant-display-option > strong {
        font-size: 15px;
        line-height: 1.2;
    }

    .catalog-variant-display-option > span {
        color: #6c9d9c;
        font-size: 12px;
        line-height: 1.35;
    }

    .catalog-social-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .catalog-social-input {
        display: grid;
        grid-template-columns: 42px minmax(0, 1fr);
        gap: 12px;
        min-height: 72px;
        align-items: center;
        background: #f8fafb;
        min-width: 0;
    }

    .catalog-social-input > span:last-child,
    .catalog-toggle-row > div,
    .catalog-option-row > div,
    .catalog-checkout-item > div {
        min-width: 0;
    }

    .catalog-social-input input {
        min-height: auto;
        padding: 0;
        border: 0;
        border-radius: 0;
        background: transparent;
    }

    .catalog-social-label {
        color: #73a6a5;
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
    }

    .catalog-toggle-row,
    .catalog-option-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 18px;
        border: 1px solid #edf2f4;
        border-radius: 16px;
        background: #f8fafb;
    }

    .catalog-option-row {
        align-items: flex-start;
        display: grid;
        grid-template-columns: 42px minmax(0, 1fr);
    }

    .catalog-switch {
        position: relative;
        width: 50px;
        height: 30px;
        flex: 0 0 auto;
    }

    .catalog-switch input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .catalog-switch i {
        position: absolute;
        inset: 0;
        border-radius: 999px;
        background: #dbe2ea;
        transition: background .18s ease;
    }

    .catalog-switch i::after {
        content: "";
        position: absolute;
        top: 4px;
        left: 4px;
        width: 22px;
        height: 22px;
        border-radius: 999px;
        background: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .18);
        transition: transform .18s ease;
    }

    .catalog-switch input:checked + i {
        background: #22e1a8;
    }

    .catalog-switch input:checked + i::after {
        transform: translateX(20px);
    }

    .catalog-number-list,
    .catalog-shipping-list {
        display: grid;
        gap: 10px;
    }

    .catalog-check-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
        gap: 10px;
    }

    .catalog-check {
        display: flex;
        align-items: center;
        gap: 9px;
        min-height: 46px;
        padding: 10px 12px;
        border: 1px solid #d9e4e7;
        border-radius: 12px;
        background: #f8fafb;
        color: #073241;
        font-size: 14px;
        font-weight: 700;
    }

    .catalog-check input {
        width: auto;
        margin: 0;
        accent-color: #22e1a8;
    }

    .catalog-checkout-grid {
        display: grid;
        gap: 12px;
    }

    .catalog-checkout-item {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto auto;
        gap: 12px;
        align-items: center;
        padding: 14px;
        border: 1px solid #edf2f4;
        border-radius: 16px;
        background: #f8fafb;
        min-width: 0;
    }

    .catalog-checkout-item strong {
        display: block;
        color: #073241;
        font-size: 14px;
    }

    .catalog-checkout-item small {
        display: block;
        margin-top: 3px;
        color: #6c9d9c;
        line-height: 1.35;
    }

    .catalog-checkout-toggle {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #073241;
        font-size: 13px;
        font-weight: 800;
        white-space: nowrap;
    }

    .catalog-checkout-toggle input {
        width: 16px;
        height: 16px;
        margin: 0;
        accent-color: #22e1a8;
    }

    .catalog-number-row,
    .catalog-shipping-row {
        display: grid;
        grid-template-columns: 34px minmax(0, 1fr);
        gap: 10px;
        align-items: center;
    }

    .catalog-shipping-row {
        grid-template-columns: 34px minmax(0, 1fr) minmax(130px, 180px);
    }

    .catalog-shipping-row--delivery-time {
        grid-template-columns: 34px minmax(0, 1.15fr) minmax(110px, 150px) minmax(150px, 1fr);
    }

    .catalog-number-badge {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        background: #e9fff6;
        color: #006857;
        font-size: 13px;
        font-weight: 900;
    }

    .catalog-actions {
        position: sticky;
        bottom: 0;
        z-index: 20;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        margin-top: 4px;
        padding: 16px 0 0;
        background: linear-gradient(180deg, rgba(245, 246, 250, 0), #f5f6fa 32%);
    }

    .catalog-actions-inner {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 14px;
        border: 1px solid #d9e4e7;
        border-radius: 18px 18px 0 0;
        background: rgba(255, 255, 255, .96);
        box-shadow: 0 -14px 34px rgba(15, 23, 42, .08);
        backdrop-filter: blur(14px);
    }

    .catalog-actions-buttons {
        display: flex;
        gap: 10px;
    }

    @media (max-width: 820px) {
        .catalog-settings-shell {
            padding-bottom: 190px;
        }

        .catalog-settings-hero,
        .catalog-card-head,
        .catalog-url-row,
        .catalog-actions-inner {
            display: grid;
        }

        .catalog-settings-grid,
        .catalog-settings-grid--three,
        .catalog-media-layout,
        .catalog-palette-grid,
        .fashion-preset-grid,
        .catalog-color-grid,
        .catalog-font-grid,
        .catalog-variant-display-grid,
        .catalog-social-grid,
        .catalog-checkout-item,
        .catalog-shipping-row {
            grid-template-columns: 1fr;
        }

        .catalog-role-grid {
            grid-template-columns: repeat(5, minmax(58px, 1fr));
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 4px;
        }

        .catalog-role-item {
            min-width: 58px;
        }

        .catalog-appearance-modal {
            padding: 12px;
        }

        .catalog-appearance-modal-head,
        .catalog-appearance-modal-body,
        .catalog-appearance-modal-foot {
            padding-inline: 16px;
        }

        .catalog-appearance-modal-body .catalog-palette-grid,
        .catalog-appearance-modal-body .catalog-font-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .catalog-settings-workspace {
            display: block;
        }

        .catalog-preview-mobile-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            margin-bottom: 14px;
            padding: 4px;
            border: 1px solid #d9e4e7;
            border-radius: 12px;
            background: #eef3f5;
        }

        .catalog-preview-mobile-tabs button {
            min-height: 42px;
            border: 0;
            border-radius: 9px;
            background: transparent;
            color: #64748b;
            font-weight: 800;
        }

        .catalog-preview-mobile-tabs button.is-active {
            background: #ffffff;
            color: #006857;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .08);
        }

        .catalog-settings-workspace.is-preview-mode .catalog-settings-form { display: none; }
        .catalog-settings-workspace:not(.is-preview-mode) .catalog-live-preview { display: none; }
        .catalog-live-preview { position: static; padding: 12px; }
        .catalog-live-preview-frame { height: min(70vh, 640px); }

        .catalog-settings-card {
            padding: 18px;
            border-radius: 16px;
        }

        .catalog-actions {
            position: fixed;
            left: 12px;
            right: 12px;
            bottom: calc(82px + env(safe-area-inset-bottom, 0px));
            padding: 0;
            background: transparent;
        }

        .catalog-actions-inner {
            border-radius: 18px;
        }

        .catalog-actions-buttons,
        .catalog-actions-buttons .btn,
        .catalog-copy-button,
        .catalog-visit-button {
            width: 100%;
        }

        .catalog-card-title {
            align-items: flex-start;
        }
    }

    .catalog-settings-shell {
        --catalog-panel-ink: #151515;
        --catalog-panel-muted: #64748b;
        --catalog-panel-subtle: #f8fafc;
        --catalog-panel-accent-soft: #fff7ed;
        --catalog-panel-accent-border: #fed7aa;
    }

    .catalog-settings-shell .catalog-settings-back,
    .catalog-settings-shell .catalog-link-action,
    .catalog-settings-shell .catalog-ai-button {
        color: var(--vendly-brand);
    }

    .catalog-settings-shell .catalog-settings-back:hover,
    .catalog-settings-shell .catalog-card-icon,
    .catalog-settings-shell .catalog-social-icon,
    .catalog-settings-shell .catalog-number-badge {
        background: var(--catalog-panel-accent-soft);
        color: var(--vendly-brand);
    }

    .catalog-settings-shell .catalog-settings-title h2,
    .catalog-settings-shell .catalog-card-title h3,
    .catalog-settings-shell .catalog-field label,
    .catalog-settings-shell .catalog-field > span,
    .catalog-settings-shell .catalog-url-card span,
    .catalog-settings-shell .catalog-color-item strong,
    .catalog-settings-shell .catalog-font-option strong,
    .catalog-settings-shell .catalog-variant-display-option > strong {
        color: var(--catalog-panel-ink);
    }

    .catalog-settings-shell .catalog-settings-title p,
    .catalog-settings-shell .catalog-card-title p,
    .catalog-settings-shell .catalog-field small,
    .catalog-settings-shell .catalog-help,
    .catalog-settings-shell .catalog-tip,
    .catalog-settings-shell .catalog-color-item span,
    .catalog-settings-shell .catalog-font-option span,
    .catalog-settings-shell .catalog-variant-display-option > span,
    .catalog-settings-shell .catalog-social-label {
        color: var(--catalog-panel-muted);
    }

    .catalog-settings-shell .catalog-copy-button {
        border-color: var(--catalog-panel-ink);
        background: var(--catalog-panel-ink);
        color: #ffffff;
        box-shadow: 0 12px 24px rgba(15, 23, 42, .12);
    }

    .catalog-settings-shell .catalog-visit-button {
        color: var(--catalog-panel-ink);
    }

    .catalog-settings-shell .catalog-ai-button,
    .catalog-settings-shell .catalog-upload-card:hover,
    .catalog-settings-shell .catalog-font-option.is-selected,
    .catalog-settings-shell .catalog-variant-display-option.is-selected,
    .catalog-settings-shell .catalog-variant-display-option:has(input:checked) {
        border-color: var(--vendly-brand);
    }

    .catalog-settings-shell .catalog-upload-card:hover,
    .catalog-settings-shell .catalog-font-option.is-selected,
    .catalog-settings-shell .catalog-variant-display-option.is-selected,
    .catalog-settings-shell .catalog-variant-display-option:has(input:checked) {
        background: var(--catalog-panel-accent-soft);
        color: var(--catalog-panel-ink);
    }

    .catalog-settings-shell .catalog-font-option.is-selected::after,
    .catalog-settings-shell .catalog-variant-display-option.is-selected::after,
    .catalog-settings-shell .catalog-variant-display-option:has(input:checked)::after,
    .catalog-settings-shell .catalog-switch input:checked + i {
        background: var(--vendly-brand);
    }

    .catalog-settings-shell .catalog-field input:focus,
    .catalog-settings-shell .catalog-field select:focus,
    .catalog-settings-shell .catalog-field textarea:focus {
        border-color: var(--vendly-brand);
        box-shadow: 0 0 0 4px var(--vendly-brand-focus);
    }
</style>

<div class="catalog-settings-shell">
    <div class="catalog-settings-hero">
        <div class="catalog-settings-title">
            <a href="/dashboard" class="catalog-settings-back" aria-label="Volver al panel">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5"></path>
                    <path d="m12 19-7-7 7-7"></path>
                </svg>
            </a>
            <div>
                <h2>Configurar tienda</h2>
                <p>Personaliza el diseño, información y contenido público de tu tienda online.</p>
            </div>
        </div>
        <span class="catalog-plan-pill">{{ $store->planLabel() }}</span>
    </div>

    @if (session('success'))
        <div class="flash success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="flash error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="catalog-preview-mobile-tabs" data-preview-tabs>
        <button type="button" class="is-active" data-preview-mode="edit">Editar</button>
        <button type="button" data-preview-mode="preview">Vista previa</button>
    </div>

    <div class="catalog-settings-workspace" data-settings-workspace>
    <form method="POST" action="/admin/store-settings" enctype="multipart/form-data" class="catalog-settings-form">
        @csrf

        <section class="catalog-settings-card">
            <div class="catalog-card-head">
                <div class="catalog-card-title">
                    <span class="catalog-card-icon" aria-hidden="true">Aa</span>
                    <div>
                        <h3>Identidad de tu tienda</h3>
                    </div>
                </div>
            </div>

            <div class="catalog-field">
                <label for="store_name">Nombre de la tienda</label>
                <input id="store_name" type="text" name="name" value="{{ old('name', $store->name) }}" placeholder="Nombre tienda" required>
                <small>Este nombre aparece en el encabezado, footer y vista previa. Cambiarlo no modifica el enlace de tu tienda.</small>
            </div>
        </section>

        <section class="catalog-settings-card">
            <div class="catalog-card-head">
                <div class="catalog-card-title">
                    <span class="catalog-card-icon" aria-hidden="true">$</span>
                    <div>
                        <h3>Moneda de la tienda</h3>
                    </div>
                </div>
            </div>

            <div class="catalog-field">
                <label for="currency_code">Moneda base</label>
                <select id="currency_code" name="currency_code">
                    @foreach(\App\Models\Store::currencyOptions() as $currencyCode => $currencyLabel)
                        <option value="{{ $currencyCode }}" @selected(old('currency_code', $store->currencyCode()) === $currencyCode)>{{ $currencyLabel }}</option>
                    @endforeach
                </select>
                <small>Los precios nuevos y existentes se interpretan en esta moneda. Las órdenes guardan la moneda usada al comprar.</small>
            </div>
        </section>

        @if(\App\Models\Store::supportsPromoModalColumns())
            <section class="catalog-settings-card promo-modal-settings-card">
                <div class="catalog-card-head">
                    <div class="catalog-card-title">
                        <span class="catalog-card-icon" aria-hidden="true">↗</span>
                        <div>
                            <h3>Promoción de entrada</h3>
                        </div>
                    </div>
                    <span class="catalog-pro-pill">Imagen</span>
                </div>

                <p class="catalog-help">Muestra una imagen promocional al entrar a la portada de tu tienda.</p>
                <label class="catalog-switch">
                    <input type="checkbox" name="promo_modal_enabled" value="1" @checked((bool) old('promo_modal_enabled', $store->promo_modal_enabled ?? false))>
                    <i></i>
                    <span>Mostrar promoción al entrar</span>
                </label>

                <div class="catalog-settings-grid catalog-settings-grid--two" style="margin-top:18px;">
                    <div class="catalog-field">
                        <label for="promo_modal_link">Enlace al hacer clic</label>
                        <input id="promo_modal_link" type="url" name="promo_modal_link" value="{{ old('promo_modal_link', $store->promo_modal_link) }}" placeholder="https://tutienda.com/ofertas">
                        <small>La imagen completa será clicable.</small>
                    </div>
                    <div class="catalog-field">
                        <label for="promo_modal_frequency">Frecuencia</label>
                        <select id="promo_modal_frequency" name="promo_modal_frequency">
                            <option value="session" @selected(old('promo_modal_frequency', $store->promo_modal_frequency ?? 'session') === 'session')>Una vez por sesión</option>
                            <option value="day" @selected(old('promo_modal_frequency', $store->promo_modal_frequency ?? 'session') === 'day')>Una vez al día</option>
                            <option value="always" @selected(old('promo_modal_frequency', $store->promo_modal_frequency ?? 'session') === 'always')>En cada entrada</option>
                        </select>
                    </div>
                </div>

                <div class="catalog-field" style="margin-top:18px;">
                    <label for="promo_modal_image">Imagen promocional</label>
                    <div class="promo-modal-upload">
                        @if($store->promo_modal_image)
                            <img src="{{ asset('storage/' . $store->promo_modal_image) }}" alt="Promoción actual" class="promo-modal-upload__preview">
                        @else
                            <div class="promo-modal-upload__empty">Sube una imagen horizontal o vertical</div>
                        @endif
                        <input id="promo_modal_image" type="file" name="promo_modal_image" accept="image/*" data-max-size="8388608">
                    </div>
                    @if($store->promo_modal_image)
                        <label class="catalog-checkbox" style="margin-top:10px;">
                            <input type="checkbox" name="remove_promo_modal_image" value="1">
                            <span>Quitar imagen promocional</span>
                        </label>
                    @endif
                    <small>Recomendado: 1200 × 900 px. Usa texto grande y deja espacio seguro en los bordes.</small>
                </div>
            </section>
        @endif

        @if(\App\Models\Store::supportsGlobalDiscountColumns())
            <section class="catalog-settings-card">
                <div class="catalog-card-head">
                    <div class="catalog-card-title">
                        <span class="catalog-card-icon" aria-hidden="true">%</span>
                        <div>
                            <h3>Oferta global</h3>
                        </div>
                    </div>
                    <span class="catalog-pro-pill">Premium</span>
                </div>

                @if($store->allowsGlobalDiscount())
                    <label class="catalog-switch">
                        <input type="checkbox" name="global_discount_enabled" value="1" @checked($globalDiscountEnabled)>
                        <i></i>
                        <span>Activar oferta en toda la tienda</span>
                    </label>

                    <div class="catalog-settings-grid catalog-settings-grid--three" style="margin-top:18px;">
                        <div class="catalog-field">
                            <label for="global_discount_type">Tipo de descuento</label>
                            <select id="global_discount_type" name="global_discount_type">
                                <option value="percentage" @selected($globalDiscountType === 'percentage')>Porcentaje</option>
                                <option value="fixed" @selected($globalDiscountType === 'fixed')>Valor fijo</option>
                            </select>
                        </div>

                        <div class="catalog-field">
                            <label for="global_discount_value">Descuento</label>
                            <input id="global_discount_value" type="number" min="0" step="0.01" name="global_discount_value" value="{{ $globalDiscountValue }}" placeholder="Ej: 20">
                            <small>Si eliges porcentaje, máximo se aplicará 99%.</small>
                        </div>

                        <div class="catalog-field">
                            <label for="global_discount_label">Etiqueta visible</label>
                            <input id="global_discount_label" type="text" name="global_discount_label" value="{{ $globalDiscountLabel }}" maxlength="40" placeholder="Oferta">
                            <small>Se mostrará como insignia en los productos.</small>
                        </div>
                    </div>
                @else
                    <p class="catalog-help">Actualiza a Premium para activar descuentos en toda la tienda.</p>
                @endif
            </section>
        @endif

        <section class="catalog-settings-card">
            <div class="catalog-card-head">
                <div class="catalog-card-title">
                    <span class="catalog-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="3"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="m21 15-5-5L5 21"></path></svg>
                    </span>
                    <div>
                        <h3>Identidad visual</h3>
                    </div>
                </div>
            </div>

            @include('admin.partials.ai-content-tools', ['aiStore' => $store, 'aiContext' => 'store_images'])

            <div class="catalog-media-layout">
                <div class="catalog-upload-group">
                    <span class="catalog-upload-label">Logo</span>
                    <small class="catalog-help">400 x 400px</small>
                    <div class="catalog-upload-row">
                        <label class="catalog-upload-card" for="store_logo_image">
                            @if ($store->logo_image)
                                <img class="catalog-upload-preview" src="{{ asset('storage/' . $store->logo_image) }}" alt="{{ $store->name }}">
                            @else
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 16V4"></path><path d="m7 9 5-5 5 5"></path><path d="M20 16v4H4v-4"></path></svg>
                            @endif
                            <input id="store_logo_image" type="file" name="logo_image" accept="image/*" data-optimize-image data-max-width="720" data-max-height="720" data-quality="0.86" data-output="webp" data-max-size="4194304">
                        </label>
                    </div>
                </div>

                <div class="catalog-upload-group">
                    <span class="catalog-upload-label">Banner</span>
                    <small class="catalog-help">1536 x 512px recomendado</small>
                    <div class="catalog-upload-row">
                        <label class="catalog-upload-card catalog-upload-card--wide" for="store_cover_image">
                            @if ($store->cover_image)
                                <img class="catalog-upload-preview" src="{{ asset('storage/' . $store->cover_image) }}" alt="{{ $store->name }}">
                            @else
                                <span>Subir banner</span>
                            @endif
                            <input id="store_cover_image" type="file" name="cover_image" accept="image/*" data-optimize-image data-max-width="1920" data-max-height="1080" data-quality="0.82" data-output="webp" data-max-size="4194304">
                        </label>
                    </div>
                </div>

                @if(\App\Models\Store::supportsHeroOverlayColumns())
                    <div class="catalog-toggle-row catalog-field--full">
                        <div>
                            <strong>Texto y boton sobre portada</strong>
                            <p class="catalog-help" style="margin:4px 0 0;">Activalo para mostrar una capa de texto sobre el banner de la tienda.</p>
                        </div>
                        <label class="catalog-switch">
                            <input type="checkbox" name="show_hero_overlay" value="1" @checked((bool) old('show_hero_overlay', $store->show_hero_overlay ?? false))>
                            <i></i>
                        </label>
                    </div>
                    <div class="catalog-field">
                        <label for="hero_overlay_eyebrow">Texto pequeno</label>
                        <input id="hero_overlay_eyebrow" type="text" name="hero_overlay_eyebrow" value="{{ old('hero_overlay_eyebrow', $store->hero_overlay_eyebrow) }}" maxlength="80" placeholder="Nueva coleccion">
                        <small>Ej: Oferta especial, nueva coleccion o temporada.</small>
                    </div>
                    <div class="catalog-field">
                        <label for="hero_overlay_title">Texto sobre portada</label>
                        <input id="hero_overlay_title" type="text" name="hero_overlay_title" value="{{ old('hero_overlay_title', $store->hero_overlay_title) }}" maxlength="120" placeholder="Nueva colección">
                        <small>Se muestra sobre el banner de la tienda.</small>
                    </div>
                    @if($store->isTechnologyStore() && \App\Models\Store::supportsHeroOverlaySubtitleColumn())
                        <div class="catalog-field">
                            <label for="hero_overlay_subtitle">Subtítulo del banner</label>
                            <input id="hero_overlay_subtitle" type="text" name="hero_overlay_subtitle" value="{{ old('hero_overlay_subtitle', $store->hero_overlay_subtitle) }}" maxlength="240" placeholder="Ej: Repuestos importados y nacionales de alta calidad">
                            <small>Se muestra debajo del título en la portada de tecnología.</small>
                        </div>
                    @endif
                    <div class="catalog-field">
                        <label for="hero_overlay_button_text">Texto del botón</label>
                        <input id="hero_overlay_button_text" type="text" name="hero_overlay_button_text" value="{{ old('hero_overlay_button_text', $store->hero_overlay_button_text) }}" maxlength="60" placeholder="Comprar ahora">
                        <small>Si lo dejas vacío se usará "Comprar ahora".</small>
                    </div>
                    <div class="catalog-field catalog-field--full">
                        <label for="hero_overlay_button_url">Enlace del botón</label>
                        <input id="hero_overlay_button_url" type="text" name="hero_overlay_button_url" value="{{ old('hero_overlay_button_url', $store->hero_overlay_button_url) }}" maxlength="255" placeholder="/productos o https://...">
                        <small>Si lo dejas vacío llevará a todos los productos.</small>
                    </div>
                @endif

                <div class="catalog-field catalog-field--full">
                    <label for="shop_copy">Descripción</label>
                    <textarea id="shop_copy" name="shop_copy" maxlength="1000" placeholder="Ej: Tienda de ropa deportiva con envíos a todo el país...">{{ old('shop_copy', $store->shop_copy) }}</textarea>
                    <span class="catalog-text-count">Max. 1000</span>
                </div>
            </div>
        </section>

        @if($store->allowsFullCustomization())
            <section class="catalog-settings-card">
                <div class="catalog-card-head">
                    <div class="catalog-card-title">
                        <span class="catalog-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="13.5" cy="6.5" r=".5"></circle><circle cx="17.5" cy="10.5" r=".5"></circle><circle cx="8.5" cy="7.5" r=".5"></circle><circle cx="6.5" cy="12.5" r=".5"></circle><path d="M12 22a10 10 0 1 1 10-10c0 3-2 3-4 3h-1.5a2.5 2.5 0 0 0 0 5H18c1 0 1 2-6 2Z"></path></svg>
                        </span>
                        <div>
                            <h3>Colores</h3>
                        </div>
                    </div>
                    <button type="button" class="catalog-link-action" data-reset-theme>Restaurar</button>
                </div>

	                @php
	                    $selectedBrandColor = \App\Support\BrandTheme::normalizeColor(old('brand_color', $store->brand_color), '#111111');
	                    $selectedBackgroundColor = \App\Support\BrandTheme::normalizeColor(old('background_color', $store->background_color), '#ffffff');
	                    $selectedTextColor = \App\Models\Store::automaticTextColorFor($selectedBackgroundColor);
	                    $selectedFontFamily = old('font_family', $store->font_family ?: 'system');
	                    $selectedFontFamily = array_key_exists($selectedFontFamily, \App\Models\Store::FONT_FAMILIES) ? $selectedFontFamily : 'system';
	                    $fashionStylePresets = [
	                        ['name' => 'Urbano', 'description' => 'Streetwear, drops y energia comercial.', 'brand' => '#ff6b00', 'background' => '#ffffff', 'font' => 'system'],
	                        ['name' => 'Boutique', 'description' => 'Suave, femenino y editorial.', 'brand' => '#d9799f', 'background' => '#fff7fa', 'font' => 'serif'],
	                        ['name' => 'Minimal', 'description' => 'Limpio para catalogos premium.', 'brand' => '#111111', 'background' => '#ffffff', 'font' => 'system'],
	                        ['name' => 'Premium', 'description' => 'Oscuro, sobrio y de alto contraste.', 'brand' => '#c99a3f', 'background' => '#111111', 'font' => 'serif'],
	                        ['name' => 'Deportivo', 'description' => 'Activo, fresco y facil de escanear.', 'brand' => '#2563eb', 'background' => '#f8fbff', 'font' => 'system'],
	                        ['name' => 'Outlet', 'description' => 'Directo para descuentos y remates.', 'brand' => '#ef233c', 'background' => '#fff7ed', 'font' => 'rounded'],
	                    ];
	                    $catalogPalettes = [
	                        ['name' => 'Clasica', 'description' => 'Negro, blanco y contraste limpio.', 'brand' => '#111111', 'background' => '#ffffff'],
	                        ['name' => 'Vendly', 'description' => 'Naranja comercial con fondo claro.', 'brand' => '#ff6b00', 'background' => '#ffffff'],
	                        ['name' => 'Natural', 'description' => 'Verde suave para marcas cercanas.', 'brand' => '#007c68', 'background' => '#f7fbf8'],
	                        ['name' => 'Boutique', 'description' => 'Elegante para moda y belleza.', 'brand' => '#7c3aed', 'background' => '#fbf8ff'],
	                        ['name' => 'Tecnologia', 'description' => 'Azul profundo para productos tech.', 'brand' => '#0f4c81', 'background' => '#f5f8ff'],
	                        ['name' => 'Energia', 'description' => 'Rojo vibrante para promociones.', 'brand' => '#dc2626', 'background' => '#fff7f4'],
	                        ['name' => 'Premium', 'description' => 'Dorado sobrio para tiendas finas.', 'brand' => '#b7791f', 'background' => '#fffaf0'],
	                        ['name' => 'Minimal', 'description' => 'Gris moderno y muy neutral.', 'brand' => '#334155', 'background' => '#f8fafc'],
	                    ];
	                    $selectedPalette = collect($catalogPalettes)->first(function ($palette) use ($selectedBrandColor, $selectedBackgroundColor) {
	                        return strcasecmp($selectedBrandColor, $palette['brand']) === 0
	                            && strcasecmp($selectedBackgroundColor, $palette['background']) === 0;
	                    });
	                    $selectedPaletteName = $selectedPalette['name'] ?? 'Personalizada';
	                @endphp

                    @if(($store->business_type ?? 'store') === 'fashion')
                        <div class="fashion-preset-head">
                            <strong>Estilos prediseñados para ropa</strong>
                            <span>Elige una combinacion de colores y tipografia para cambiar el look de la tienda rapido.</span>
                        </div>
                        <div class="fashion-preset-grid" data-fashion-preset-picker>
                            @foreach($fashionStylePresets as $preset)
                                @php
                                    $presetText = \App\Models\Store::automaticTextColorFor($preset['background']);
                                    $isSelectedFashionPreset = strcasecmp($selectedBrandColor, $preset['brand']) === 0
                                        && strcasecmp($selectedBackgroundColor, $preset['background']) === 0
                                        && $selectedFontFamily === $preset['font'];
                                @endphp
                                <button
                                    type="button"
                                    class="fashion-preset-card @if($isSelectedFashionPreset) is-selected @endif"
                                    data-fashion-preset-brand="{{ $preset['brand'] }}"
                                    data-fashion-preset-background="{{ $preset['background'] }}"
                                    data-fashion-preset-text="{{ $presetText }}"
                                    data-fashion-preset-font="{{ $preset['font'] }}"
                                >
                                    <span class="fashion-preset-preview" style="background: {{ $preset['background'] }}; color: {{ $presetText }};">
                                        <span class="fashion-preset-top">
                                            <span class="fashion-preset-dot" style="background: {{ $preset['brand'] }}"></span>
                                            <span class="fashion-preset-dot" style="background: {{ $presetText }}"></span>
                                            <span class="fashion-preset-dot" style="background: {{ $preset['background'] }}"></span>
                                        </span>
                                        <span class="fashion-preset-line" style="background: {{ $presetText }}"></span>
                                        <span class="fashion-preset-cta" style="background: {{ $preset['brand'] }}"></span>
                                    </span>
                                    <span class="fashion-preset-name">
                                        <strong>{{ $preset['name'] }}</strong>
                                        <span>{{ $preset['description'] }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                <div class="catalog-appearance-tools">
                    <div class="catalog-appearance-toolbar">
                        <p>¿No sabes qué elegir? Carga una paleta lista:</p>
                        <button type="button" class="catalog-link-action" data-reset-theme>Volver a los originales</button>
                    </div>
                    <button type="button" class="catalog-palette-trigger" data-appearance-modal-trigger="palette" aria-haspopup="dialog" aria-controls="palette-modal" aria-expanded="false">
                        <span class="catalog-palette-trigger-copy">
                            <strong data-selected-palette-name>{{ $selectedPaletteName }}</strong>
                            <span>Paleta de colores</span>
                        </span>
                        <span class="catalog-palette-swatches" aria-hidden="true">
                            <span class="catalog-palette-swatch" style="background: {{ $selectedBrandColor }}"></span>
                            <span class="catalog-palette-swatch" style="background: {{ $selectedBackgroundColor }}"></span>
                            <span class="catalog-palette-swatch" style="background: {{ $selectedTextColor }}"></span>
                            <span class="catalog-palette-swatch" style="background: {{ \App\Support\BrandTheme::mixWithWhite($selectedBrandColor, .1) }}"></span>
                        </span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"></path></svg>
                    </button>
                </div>

                <div class="catalog-appearance-modal" data-appearance-modal="palette" hidden>
                    <div id="palette-modal" class="catalog-appearance-modal-card" role="dialog" aria-modal="true" aria-labelledby="palette-modal-title">
                        <div class="catalog-appearance-modal-head"><h4 id="palette-modal-title">Elige una paleta</h4><button type="button" class="catalog-appearance-modal-close" data-appearance-modal-close aria-label="Cerrar">&times;</button></div>
                        <div class="catalog-appearance-modal-body">
                            <div class="catalog-palette-grid" data-palette-picker>
	                    @foreach($catalogPalettes as $palette)
	                        @php
	                            $paletteText = \App\Models\Store::automaticTextColorFor($palette['background']);
	                            $isSelectedPalette = strcasecmp($selectedBrandColor, $palette['brand']) === 0
	                                && strcasecmp($selectedBackgroundColor, $palette['background']) === 0;
	                        @endphp
	                        <button
	                            type="button"
	                            class="catalog-palette-option @if($isSelectedPalette) is-selected @endif"
	                            data-palette-name="{{ $palette['name'] }}"
	                            data-palette-brand="{{ $palette['brand'] }}"
	                            data-palette-background="{{ $palette['background'] }}"
	                            data-palette-text="{{ $paletteText }}"
	                        >
	                            <span class="catalog-palette-swatches" aria-hidden="true">
	                                <span class="catalog-palette-swatch" style="background: {{ $palette['brand'] }}"></span>
	                                <span class="catalog-palette-swatch" style="background: {{ $palette['background'] }}"></span>
	                                <span class="catalog-palette-swatch" style="background: {{ $paletteText }}"></span>
	                            </span>
	                            <span>
	                                <strong>{{ $palette['name'] }}</strong>
	                                <span>{{ $palette['description'] }}</span>
	                            </span>
	                        </button>
	                    @endforeach
                            </div>
                        </div>
                        <div class="catalog-appearance-modal-foot"><button type="button" class="catalog-appearance-modal-cancel" data-appearance-modal-close>Cancelar</button></div>
                    </div>
                </div>

	                <div class="catalog-role-grid">
                    <label class="catalog-color-item">
                        <input class="catalog-color-swatch" type="color" name="brand_color" value="{{ $selectedBrandColor }}" data-theme-color-input="brand">
                        <strong>Acento</strong>
                    </label>
                    <label class="catalog-color-item">
                        <input class="catalog-color-swatch" type="color" name="background_color" value="{{ $selectedBackgroundColor }}" data-theme-color-input="background">
                        <strong>Fondo</strong>
                    </label>
                    <span class="catalog-role-item"><span class="catalog-role-swatch" data-derived-color="header" style="background: {{ \App\Support\BrandTheme::mixWithWhite($selectedBrandColor, .1) }}"></span><strong>Encabezado</strong></span>
                    <label class="catalog-color-item">
                        <input class="catalog-color-swatch" type="color" value="{{ $selectedTextColor }}" disabled>
                        <input type="hidden" name="text_color" value="{{ $selectedTextColor }}" data-theme-color-input="text">
                        <strong>Texto</strong>
                    </label>
                    <span class="catalog-role-item"><span class="catalog-role-swatch" data-derived-color="secondary" style="background: {{ $selectedBackgroundColor }}"></span><strong>Secundario</strong></span>
                </div>
            </section>

            <section class="catalog-settings-card">
                <div class="catalog-card-head">
                    <div class="catalog-card-title">
                        <span class="catalog-card-icon" aria-hidden="true">Aa</span>
                        <div>
                            <h3>Tipografía</h3>
                        </div>
                    </div>
                </div>

                <div class="catalog-font-grid catalog-font-grid--featured" data-font-picker>
                    @foreach(array_slice(\App\Models\Store::FONT_FAMILIES, 0, 3, true) as $value => $font)
                        <button type="button" class="catalog-font-option @if($selectedFontFamily === $value) is-selected @endif" data-font-value="{{ $value }}" style="font-family: {{ $font['css'] }};">
                            <strong>{{ $font['label'] }}</strong>
                            <span>AaBbCc 123</span>
                        </button>
                    @endforeach
                    <button type="button" class="catalog-font-more" data-appearance-modal-trigger="font" aria-haspopup="dialog" aria-controls="font-modal" aria-expanded="false">+<br>Ver más</button>
                </div>
                <div class="catalog-appearance-modal" data-appearance-modal="font" hidden>
                    <div id="font-modal" class="catalog-appearance-modal-card" role="dialog" aria-modal="true" aria-labelledby="font-modal-title">
                        <div class="catalog-appearance-modal-head"><h4 id="font-modal-title">Elige una tipografía</h4><button type="button" class="catalog-appearance-modal-close" data-appearance-modal-close aria-label="Cerrar">&times;</button></div>
                        <div class="catalog-appearance-modal-body">
                            <div class="catalog-font-grid" data-font-picker>
                                @foreach(\App\Models\Store::FONT_FAMILIES as $value => $font)
                                    <button type="button" class="catalog-font-option @if($selectedFontFamily === $value) is-selected @endif" data-font-value="{{ $value }}" style="font-family: {{ $font['css'] }};"><strong>{{ $font['label'] }}</strong><span>AaBbCc 123</span></button>
                                @endforeach
                            </div>
                        </div>
                        <div class="catalog-appearance-modal-foot"><button type="button" class="catalog-appearance-modal-cancel" data-appearance-modal-close>Cancelar</button></div>
                    </div>
                </div>
                <select id="font_family" class="catalog-font-select" name="font_family">
                    @foreach(\App\Models\Store::fontFamilyOptions() as $value => $label)
                        <option value="{{ $value }}" @selected($selectedFontFamily === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </section>
        @else
            <section class="catalog-settings-card">
                <div class="catalog-card-head">
                    <div class="catalog-card-title">
                        <span class="catalog-card-icon" aria-hidden="true">Aa</span>
                        <div>
                            <h3>Apariencia avanzada</h3>
                        </div>
                    </div>
                    <span class="catalog-pro-pill">Pro</span>
                </div>
                <p class="catalog-help">Tu plan actual mantiene logo, portada y datos principales.</p>
            </section>
        @endif

        <section class="catalog-settings-card">
            <div class="catalog-card-head">
                <div class="catalog-card-title">
                    <span class="catalog-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.8 19.8 0 0 1 3.1 5.18 2 2 0 0 1 5.11 3h3a2 2 0 0 1 2 1.72c.12.9.32 1.78.59 2.63a2 2 0 0 1-.45 2.11L9 10.7a16 16 0 0 0 4.3 4.3l1.24-1.25a2 2 0 0 1 2.11-.45c.85.27 1.73.47 2.63.59A2 2 0 0 1 22 16.92z"></path></svg>
                    </span>
                    <div>
                        <h3>WhatsApp de contacto</h3>
                    </div>
                </div>
            </div>
            <div class="catalog-settings-grid">
                <div class="catalog-field">
                    <label for="store_whatsapp">WhatsApp</label>
                    <input id="store_whatsapp" type="text" name="whatsapp" value="{{ old('whatsapp', $store->whatsapp) }}" placeholder="300 123 4567" required>
                    <small>Tip: tus clientes usarán este número para dudas, compras y confirmaciones.</small>
                </div>
                <div class="catalog-field">
                    <label for="store_location">Dirección / ubicación</label>
                    <input id="store_location" type="text" name="location" value="{{ old('location', $store->location) }}" placeholder="Calle 123 #45-67, Bogota">
                </div>
            </div>
        </section>

        <section class="catalog-settings-card">
            <div class="catalog-card-head">
                <div class="catalog-card-title">
                    <span class="catalog-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6Z"></path><rect x="2" y="9" width="4" height="12"></rect><circle cx="4" cy="4" r="2"></circle></svg>
                    </span>
                    <div>
                        <h3>Redes sociales</h3>
                    </div>
                </div>
            </div>
            <div class="catalog-social-grid">
                <label class="catalog-social-input">
                    <span class="catalog-social-icon">IG</span>
                    <span>
                        <span class="catalog-social-label">Instagram</span>
                        <input type="url" name="instagram_url" value="{{ old('instagram_url', $store->instagram_url) }}" placeholder="https://instagram.com/usuario">
                    </span>
                </label>
                <label class="catalog-social-input">
                    <span class="catalog-social-icon">FB</span>
                    <span>
                        <span class="catalog-social-label">Facebook</span>
                        <input type="url" name="facebook_url" value="{{ old('facebook_url', $store->facebook_url) }}" placeholder="https://facebook.com/...">
                    </span>
                </label>
                <label class="catalog-social-input">
                    <span class="catalog-social-icon">TT</span>
                    <span>
                        <span class="catalog-social-label">TikTok</span>
                        <input type="url" name="tiktok_url" value="{{ old('tiktok_url', $store->tiktok_url) }}" placeholder="https://tiktok.com/@usuario">
                    </span>
                </label>
                <label class="catalog-social-input">
                    <span class="catalog-social-icon">WEB</span>
                    <span>
                        <span class="catalog-social-label">Web</span>
                        <input class="catalog-readonly" type="text" value="{{ $storeUrl }}" readonly>
                    </span>
                </label>
            </div>
        </section>

        @if($store->allowsCommercialNotices())
            <section class="catalog-settings-card">
                <div class="catalog-card-head">
                    <div class="catalog-card-title">
                        <span class="catalog-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 11 18-5v12L3 14v-3Z"></path><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path></svg>
                        </span>
                        <div>
                            <h3>Barra de anuncios</h3>
                        </div>
                    </div>
                </div>

                @include('admin.partials.ai-content-tools', ['aiStore' => $store, 'aiContext' => 'announcements'])

                <div class="catalog-settings-grid">
                    <div class="catalog-field">
                        <label for="free_shipping_minimum">Envío gratis desde</label>
                        <input id="free_shipping_minimum" type="number" name="free_shipping_minimum" value="{{ old('free_shipping_minimum', $store->free_shipping_minimum) }}" min="0" step="1000" placeholder="Ej: 150000">
                        <small>Si agregas un monto, se mostrará automáticamente como aviso superior.</small>
                    </div>
                    <div class="catalog-field catalog-field--full">
                        <span>Avisos rotativos</span>
                        <div class="catalog-number-list">
                            @for($announcementIndex = 0; $announcementIndex < 5; $announcementIndex++)
                                <label class="catalog-number-row">
                                    <span class="catalog-number-badge">{{ $announcementIndex + 1 }}</span>
                                    <input
                                        type="text"
                                        name="announcement_items[{{ $announcementIndex }}][text]"
                                        value="{{ old('announcement_items.' . $announcementIndex . '.text', $announcementTexts[$announcementIndex] ?? '') }}"
                                        maxlength="140"
                                        placeholder="{{ ['10% OFF pagando por transferencia', 'Entregas hoy hasta las 6:00 p.m.', 'Recoge en tienda sin costo adicional', 'Aceptamos Nequi, Daviplata y efectivo', 'Pedidos personalizados por WhatsApp'][$announcementIndex] }}"
                                    >
                                </label>
                            @endfor
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <section class="catalog-settings-card">
            <div class="catalog-card-head">
                <div class="catalog-card-title">
                    <span class="catalog-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 21v-7"></path><path d="M4 10V3"></path><path d="M12 21v-9"></path><path d="M12 8V3"></path><path d="M20 21v-5"></path><path d="M20 12V3"></path><path d="M2 14h4"></path><path d="M10 8h4"></path><path d="M18 16h4"></path></svg>
                    </span>
                    <div>
                        <h3>Opciones</h3>
                    </div>
                </div>
            </div>

            @if($store->allowsFullCustomization())
                <div class="catalog-option-row">
                    <span class="catalog-card-icon" aria-hidden="true">↕</span>
                    <div class="catalog-field">
                        <label for="responsive_product_columns">Columnas de productos en responsive</label>
                        <select id="responsive_product_columns" name="responsive_product_columns">
                            <option value="1" @selected((int) old('responsive_product_columns', $store->responsive_product_columns ?? 2) === 1)>1 columna</option>
                            <option value="2" @selected((int) old('responsive_product_columns', $store->responsive_product_columns ?? 2) === 2)>2 columnas</option>
                            <option value="3" @selected((int) old('responsive_product_columns', $store->responsive_product_columns ?? 2) === 3)>3 columnas</option>
                        </select>
                        <small>Elige cómo se acomodan los productos en pantallas pequeñas.</small>
                    </div>
                </div>
                @if(($store->isFashionStore() || $store->isDefaultStore() || $store->isTechnologyStore()) && \App\Models\Store::supportsColorVariantDisplayColumn())
                    <div class="catalog-option-row" style="margin-top:12px;">
                        <span class="catalog-card-icon" aria-hidden="true">●</span>
                        <div class="catalog-field">
                            <span>Colores en detalle de producto</span>
                            <div class="catalog-variant-display-grid" data-color-variant-display-picker>
                                <label class="catalog-variant-display-option @if($selectedColorVariantDisplay === \App\Models\Store::COLOR_VARIANT_DISPLAY_SWATCH) is-selected @endif" data-color-variant-display-option>
                                    <input type="radio" name="color_variant_display" value="{{ \App\Models\Store::COLOR_VARIANT_DISPLAY_SWATCH }}" @checked($selectedColorVariantDisplay === \App\Models\Store::COLOR_VARIANT_DISPLAY_SWATCH)>
                                    <div class="catalog-variant-preview" aria-hidden="true">
                                        <i class="catalog-variant-dot" style="--preview-color:#111111"></i>
                                        <i class="catalog-variant-dot" style="--preview-color:#f2a0b7"></i>
                                        <i class="catalog-variant-dot" style="--preview-color:#173a63"></i>
                                    </div>
                                    <strong>Círculos de color</strong>
                                    <span>Usa muestras visuales. Es la opción predeterminada.</span>
                                </label>
                                <label class="catalog-variant-display-option @if($selectedColorVariantDisplay === \App\Models\Store::COLOR_VARIANT_DISPLAY_LABEL) is-selected @endif" data-color-variant-display-option>
                                    <input type="radio" name="color_variant_display" value="{{ \App\Models\Store::COLOR_VARIANT_DISPLAY_LABEL }}" @checked($selectedColorVariantDisplay === \App\Models\Store::COLOR_VARIANT_DISPLAY_LABEL)>
                                    <div class="catalog-variant-preview" aria-hidden="true">
                                        <i class="catalog-variant-name">Negro</i>
                                        <i class="catalog-variant-name">Rosado</i>
                                        <i class="catalog-variant-name">Azul</i>
                                    </div>
                                    <strong>Nombre del color</strong>
                                    <span>Muestra botones con texto para clientes que prefieren leer la opción.</span>
                                </label>
                            </div>
                            <small>Afecta la vista de detalle de productos con colores en tu tienda normal, de tecnología o de ropa.</small>
                        </div>
                    </div>
                @endif
                <div class="catalog-toggle-row" style="margin-top:12px;">
                    <div>
                        <strong>Botón sobre la portada</strong>
                        <p class="catalog-help" style="margin:4px 0 0;">Muestra un llamado a la acción hacia todos los productos.</p>
                    </div>
                    <label class="catalog-switch">
                        <input type="checkbox" name="show_hero_products_action" value="1" @checked((bool) old('show_hero_products_action', $store->show_hero_products_action ?? false))>
                        <i></i>
                    </label>
                </div>
            @endif

            @if(($store->isFashionStore() || $store->isDefaultStore()) && \App\Models\Store::supportsFashionSizeFilterColumn())
                <div class="catalog-toggle-row" style="margin-top:12px;">
                    <div>
                        <strong>Filtro de tallas en inicio</strong>
                        <p class="catalog-help" style="margin:4px 0 0;">Muestra opciones como XS, S, M o 38, 40 para filtrar productos desde la portada.</p>
                    </div>
                    <label class="catalog-switch">
                        <input type="hidden" name="show_fashion_size_filter" value="0">
                        <input type="checkbox" name="show_fashion_size_filter" value="1" @checked($showSizeFilter)>
                        <i></i>
                    </label>
                </div>
            @endif

            <div class="catalog-toggle-row" style="margin-top:12px;">
                <div>
                    <strong>Mostrar horario de atención</strong>
                    <p class="catalog-help" style="margin:4px 0 0;">Activa este campo si quieres mostrar horarios en la tienda.</p>
                </div>
                <label class="catalog-switch">
                    <input type="checkbox" data-toggle-target="business_hours">
                    <i></i>
                </label>
            </div>
            <div class="catalog-field" style="margin-top:12px;" data-optional-block="business_hours">
                <label for="business_hours">Horario de atención</label>
                <textarea id="business_hours" name="business_hours" placeholder="Ej: Lunes a viernes 8:00 AM - 6:00 PM">{{ old('business_hours', $store->business_hours) }}</textarea>
            </div>
        </section>

        @if($store->isReservationStore())
            <section class="catalog-settings-card">
                <div class="catalog-card-head">
                    <div class="catalog-card-title">
                        <span class="catalog-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4"></path><path d="M8 2v4"></path><path d="M3 10h18"></path></svg>
                        </span>
                        <div>
                            <h3>Reservas</h3>
                        </div>
                    </div>
                </div>
                <div class="catalog-check-grid">
                    @foreach(\App\Models\Store::reservationDayOptions() as $dayValue => $dayLabel)
                        <label class="catalog-check">
                            <input type="checkbox" name="reservation_available_days[]" value="{{ $dayValue }}" @checked(in_array($dayValue, $selectedReservationDays, true))>
                            {{ $dayLabel }}
                        </label>
                    @endforeach
                </div>
                <div class="catalog-settings-grid" style="margin-top:16px;">
                    <div class="catalog-field">
                        <label for="reservation_time_start">Hora inicial</label>
                        <input id="reservation_time_start" type="time" name="reservation_time_start" value="{{ old('reservation_time_start', $store->reservation_time_start) }}">
                    </div>
                    <div class="catalog-field">
                        <label for="reservation_time_end">Hora final</label>
                        <input id="reservation_time_end" type="time" name="reservation_time_end" value="{{ old('reservation_time_end', $store->reservation_time_end) }}">
                    </div>
                </div>
            </section>
        @endif

        <section class="catalog-settings-card">
            <div class="catalog-card-head">
                <div class="catalog-card-title">
                    <span class="catalog-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Z"></path><path d="M13 2v7h7"></path></svg>
                    </span>
                    <div>
                        <h3>Información del negocio</h3>
                    </div>
                </div>
            </div>
            <div class="catalog-settings-grid">
                <div class="catalog-field">
                    <label for="mission">Misión</label>
                    <textarea id="mission" name="mission" placeholder="Que hace hoy la tienda y para que existe">{{ old('mission', $store->mission) }}</textarea>
                </div>
                <div class="catalog-field">
                    <label for="vision">Visión</label>
                    <textarea id="vision" name="vision" placeholder="Hacia donde quiere crecer la tienda">{{ old('vision', $store->vision) }}</textarea>
                </div>
            </div>
        </section>

        <div class="catalog-actions">
            <div class="catalog-actions-inner">
                <span class="catalog-help">Los cambios pueden tardar unos segundos en verse en tu tienda.</span>
                <div class="catalog-actions-buttons">
                    <a href="/dashboard" class="btn btn-secondary">Cancelar</a>
                    <button class="btn" type="submit">Guardar cambios</button>
                </div>
            </div>
        </div>
    </form>

    <aside class="catalog-live-preview" data-live-preview aria-label="Vista previa de tu tienda">
        <div class="catalog-live-preview-head">
            <div>
                <strong>Vista previa</strong>
                <span>Así se ve tu tienda pública</span>
            </div>
        </div>
        @php
            // Keep the embedded preview on the current application host. The public
            // subdomain may not have DNS/SSL configured yet, while the slug route
            // renders the same storefront without depending on that infrastructure.
            $previewUrl = route('store.show', ['slug' => $store->slug]);
        @endphp
        <iframe class="catalog-live-preview-frame" src="{{ $previewUrl }}" data-preview-url="{{ $previewUrl }}" title="Vista previa de la tienda" loading="lazy"></iframe>
        <div class="catalog-live-preview-actions">
            <button type="button" data-refresh-preview>Actualizar</button>
            <a href="{{ $storeUrl }}" target="_blank" rel="noopener">Abrir tienda</a>
        </div>
    </aside>
    </div>
</div>

@if($store->allowsAiContent())
    <script src="{{ asset('js/admin-ai-content.js') }}?v={{ filemtime(public_path('js/admin-ai-content.js')) }}" defer></script>
@endif

<script>
    (() => {
        const workspace = document.querySelector('[data-settings-workspace]');
        const previewFrame = document.querySelector('[data-live-preview] iframe');
        const previewTabs = document.querySelectorAll('[data-preview-mode]');
        const previewUrl = previewFrame?.dataset.previewUrl || '';
        const settingsForm = document.querySelector('.catalog-settings-form');
        const fontCssByValue = {
            system: 'Arial, sans-serif',
            serif: 'Georgia, "Times New Roman", serif',
            rounded: '"Trebuchet MS", Arial, sans-serif',
            mono: '"Courier New", monospace',
        };
        const previewMedia = {
            logoImage: null,
            coverImage: null,
        };
        const fileToDataUrl = (file) => new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.addEventListener('load', () => resolve(typeof reader.result === 'string' ? reader.result : null));
            reader.addEventListener('error', reject);
            reader.readAsDataURL(file);
        });
        const contrastColorFor = (hex) => {
            const value = String(hex || '').replace('#', '');
            if (!/^[0-9a-f]{6}$/i.test(value)) {
                return '#ffffff';
            }

            const channels = [0, 2, 4].map((offset) => parseInt(value.slice(offset, offset + 2), 16) / 255);
            const luminance = channels.map((channel) => channel <= .03928 ? channel / 12.92 : ((channel + .055) / 1.055) ** 2.4);
            const relativeLuminance = .2126 * luminance[0] + .7152 * luminance[1] + .0722 * luminance[2];

            return relativeLuminance > .42 ? '#111111' : '#ffffff';
        };
        const syncPreviewFile = async (input, key) => {
            const file = input?.files?.[0];
            if (!file) {
                return;
            }

            try {
                previewMedia[key] = await fileToDataUrl(file);
                postPreviewUpdate();
            } catch (error) {
                // The upload validation still handles the real form submission.
            }
        };
        const postPreviewUpdate = () => {
            if (!previewFrame?.contentWindow) {
                return;
            }

            const valueFor = (selector, fallback = '') => document.querySelector(selector)?.value || fallback;
            const fontValue = valueFor('#font_family', 'system');
            const brandColor = valueFor('[data-theme-color-input="brand"]', '#111111');

            previewFrame.contentWindow.postMessage({
                type: 'vendly-live-preview',
                brandColor,
                brandContrast: contrastColorFor(brandColor),
                backgroundColor: valueFor('[data-theme-color-input="background"]', '#ffffff'),
                textColor: valueFor('[data-theme-color-input="text"]', '#111111'),
                fontFamily: fontCssByValue[fontValue] || fontCssByValue.system,
                columns: valueFor('#responsive_product_columns', '2'),
                storeName: valueFor('[name="name"]', ''),
                heroOverlayEnabled: Boolean(document.querySelector('[name="show_hero_overlay"]')?.checked),
                heroOverlayEyebrow: valueFor('#hero_overlay_eyebrow'),
                heroOverlayTitle: valueFor('#hero_overlay_title'),
                heroOverlaySubtitle: valueFor('#hero_overlay_subtitle'),
                heroOverlayButtonText: valueFor('#hero_overlay_button_text'),
                heroOverlayButtonUrl: valueFor('#hero_overlay_button_url'),
                shopCopy: valueFor('#shop_copy'),
                logoImage: previewMedia.logoImage,
                coverImage: previewMedia.coverImage,
            }, '*');
        };
        const refreshPreview = () => {
            if (!previewFrame || !previewUrl) {
                return;
            }

            previewFrame.src = `${previewUrl}${previewUrl.includes('?') ? '&' : '?'}preview=${Date.now()}`;
        };

        const appearanceModals = document.querySelectorAll('[data-appearance-modal]');
        const closeAppearanceModals = () => {
            appearanceModals.forEach((modal) => {
                modal.hidden = true;
            });
            document.querySelectorAll('[data-appearance-modal-trigger]').forEach((trigger) => {
                trigger.setAttribute('aria-expanded', 'false');
            });
        };

        document.querySelectorAll('[data-appearance-modal-trigger]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                closeAppearanceModals();
                document.querySelector(`[data-appearance-modal="${trigger.dataset.appearanceModalTrigger}"]`)?.removeAttribute('hidden');
                trigger.setAttribute('aria-expanded', 'true');
            });
        });

        document.querySelectorAll('[data-appearance-modal-close]').forEach((button) => {
            button.addEventListener('click', closeAppearanceModals);
        });

        appearanceModals.forEach((modal) => {
            modal.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeAppearanceModals();
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeAppearanceModals();
            }
        });

        previewFrame?.addEventListener('load', postPreviewUpdate);
        settingsForm?.addEventListener('input', postPreviewUpdate);
        settingsForm?.addEventListener('change', postPreviewUpdate);
        document.getElementById('store_logo_image')?.addEventListener('change', (event) => syncPreviewFile(event.currentTarget, 'logoImage'));
        document.getElementById('store_cover_image')?.addEventListener('change', (event) => syncPreviewFile(event.currentTarget, 'coverImage'));
        document.getElementById('store_logo_image')?.addEventListener('image-upload:optimized', (event) => syncPreviewFile(event.currentTarget, 'logoImage'));
        document.getElementById('store_cover_image')?.addEventListener('image-upload:optimized', (event) => syncPreviewFile(event.currentTarget, 'coverImage'));

        previewTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const previewMode = tab.dataset.previewMode === 'preview';
                workspace?.classList.toggle('is-preview-mode', previewMode);
                previewTabs.forEach((item) => item.classList.toggle('is-active', item === tab));
            });
        });

        document.querySelector('[data-refresh-preview]')?.addEventListener('click', () => {
            refreshPreview();
        });

        refreshPreview();

        document.querySelectorAll('[data-copy-store-url]').forEach((button) => {
            button.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(button.dataset.copyStoreUrl || '');
                    const original = button.textContent;
                    button.textContent = 'Copiado';
                    window.setTimeout(() => button.textContent = original, 1600);
                } catch (error) {
                    button.textContent = 'Copia manual';
                }
            });
        });

        const fontSelect = document.getElementById('font_family');
        const fontButtons = document.querySelectorAll('[data-font-value]');
        const setSelectedFont = (value) => {
            if (fontSelect) {
                fontSelect.value = value;
            }

            fontButtons.forEach((item) => {
                item.classList.toggle('is-selected', item.dataset.fontValue === value);
            });
        };

        fontButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setSelectedFont(button.dataset.fontValue);
                syncSelectedFashionPreset();
                postPreviewUpdate();
                closeAppearanceModals();
            });
        });

        document.querySelectorAll('[data-color-variant-display-picker]').forEach((picker) => {
            const options = picker.querySelectorAll('[data-color-variant-display-option]');

            options.forEach((option) => {
                option.addEventListener('change', () => {
                    options.forEach((item) => {
                        const input = item.querySelector('input[type="radio"]');
                        item.classList.toggle('is-selected', Boolean(input && input.checked));
                    });
                });
            });
        });

        const brandInput = document.querySelector('[data-theme-color-input="brand"]');
	        const backgroundInput = document.querySelector('[data-theme-color-input="background"]');
	        const textInput = document.querySelector('[data-theme-color-input="text"]');
	        const paletteButtons = document.querySelectorAll('[data-palette-brand]');
            const fashionPresetButtons = document.querySelectorAll('[data-fashion-preset-brand]');

	        const normalizeColor = (value) => String(value || '').trim().toLowerCase();
	        const syncDerivedColors = () => {
	            const brand = normalizeColor(brandInput?.value || '#111111');
	            const background = normalizeColor(backgroundInput?.value || '#ffffff');
	            const text = normalizeColor(textInput?.value || '#111111');
	            const triggerSwatches = document.querySelectorAll('[data-appearance-modal-trigger="palette"] .catalog-palette-swatch');

	            [brand, background, text, brand].forEach((color, index) => {
	                if (triggerSwatches[index]) {
	                    triggerSwatches[index].style.background = color;
	                }
	            });

	            const headerSwatch = document.querySelector('[data-derived-color="header"]');
	            const secondarySwatch = document.querySelector('[data-derived-color="secondary"]');
	            const textColorPicker = document.querySelector('.catalog-role-grid input[type="color"][disabled]');

	            if (headerSwatch) headerSwatch.style.background = brand;
	            if (secondarySwatch) secondarySwatch.style.background = background;
	            if (textColorPicker) textColorPicker.value = text;
	        };
	        const syncSelectedPalette = () => {
	            paletteButtons.forEach((button) => {
	                const isSelected = normalizeColor(button.dataset.paletteBrand) === normalizeColor(brandInput?.value)
	                    && normalizeColor(button.dataset.paletteBackground) === normalizeColor(backgroundInput?.value);

	                button.classList.toggle('is-selected', isSelected);
	            });
	        };
        const syncPaletteLabel = () => {
            const selectedButton = Array.from(paletteButtons).find((button) => button.classList.contains('is-selected'));
            const label = document.querySelector('[data-selected-palette-name]');
            if (label) {
                label.textContent = selectedButton?.dataset.paletteName || 'Personalizada';
            }
        };
            const syncSelectedFashionPreset = () => {
                fashionPresetButtons.forEach((button) => {
                    const isSelected = normalizeColor(button.dataset.fashionPresetBrand) === normalizeColor(brandInput?.value)
                        && normalizeColor(button.dataset.fashionPresetBackground) === normalizeColor(backgroundInput?.value)
                        && String(button.dataset.fashionPresetFont || '') === String(fontSelect?.value || '');

                    button.classList.toggle('is-selected', isSelected);
                });
            };

	        paletteButtons.forEach((button) => {
	            button.addEventListener('click', () => {
	                if (brandInput) brandInput.value = button.dataset.paletteBrand;
	                if (backgroundInput) backgroundInput.value = button.dataset.paletteBackground;
	                if (textInput) textInput.value = button.dataset.paletteText;

	                syncSelectedPalette();
	                syncPaletteLabel();
                    syncSelectedFashionPreset();
	                syncDerivedColors();
                    postPreviewUpdate();
                closeAppearanceModals();
	            });
	        });

            fashionPresetButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    if (brandInput) brandInput.value = button.dataset.fashionPresetBrand;
                    if (backgroundInput) backgroundInput.value = button.dataset.fashionPresetBackground;
                    if (textInput) textInput.value = button.dataset.fashionPresetText;
                    setSelectedFont(button.dataset.fashionPresetFont);

                    syncSelectedPalette();
                    syncPaletteLabel();
                    syncSelectedFashionPreset();
	                syncDerivedColors();
                    postPreviewUpdate();
                });
            });

	        brandInput?.addEventListener('input', () => {
                syncSelectedPalette();
                syncPaletteLabel();
                syncSelectedFashionPreset();
	                syncDerivedColors();
                postPreviewUpdate();
            });
	        backgroundInput?.addEventListener('input', () => {
                syncSelectedPalette();
                syncPaletteLabel();
                syncSelectedFashionPreset();
	                syncDerivedColors();
                postPreviewUpdate();
            });
	        textInput?.addEventListener('input', () => {
                syncDerivedColors();
                postPreviewUpdate();
            });
	        fontSelect?.addEventListener('change', () => {
                syncSelectedFashionPreset();
                syncDerivedColors();
                postPreviewUpdate();
            });
	        syncSelectedPalette();
        syncPaletteLabel();
            syncSelectedFashionPreset();
	        syncDerivedColors();

	        document.querySelectorAll('[data-reset-theme]').forEach((button) => {
	            button.addEventListener('click', () => {
	                if (brandInput) brandInput.value = '#111111';
	                if (backgroundInput) backgroundInput.value = '#ffffff';
	                if (textInput) textInput.value = '#111111';
                    setSelectedFont('system');
	                syncSelectedPalette();
                syncPaletteLabel();
                    syncSelectedFashionPreset();
	                syncDerivedColors();
	                postPreviewUpdate();
	            });
	        });

        document.querySelectorAll('[data-toggle-target]').forEach((toggle) => {
            const block = document.querySelector(`[data-optional-block="${toggle.dataset.toggleTarget}"]`);
            const textarea = block?.querySelector('textarea');

            if (! block) {
                return;
            }

            const sync = () => {
                block.hidden = !toggle.checked;
                if (! toggle.checked && textarea) {
                    textarea.value = '';
                }
            };

            toggle.checked = Boolean(textarea?.value?.trim());
            toggle.addEventListener('change', sync);
            sync();
        });
    })();
</script>
@endsection
