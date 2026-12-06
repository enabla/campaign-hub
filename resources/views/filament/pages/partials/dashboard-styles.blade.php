<style>
    .ch-dash-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .dark .ch-dash-card {
        background: #111827;
        border-color: rgba(255, 255, 255, 0.12);
    }

    @media (min-width: 640px) {
        .ch-dash-card-row {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
    }

    .ch-dash-kicker {
        margin: 0;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #d97706;
    }

    .dark .ch-dash-kicker {
        color: #fbbf24;
    }

    .ch-dash-heading {
        margin: 6px 0 4px;
        font-size: 22px;
        font-weight: 800;
        line-height: 1.25;
        color: #111827;
    }

    .dark .ch-dash-heading {
        color: #f9fafb;
    }

    .ch-dash-code {
        display: inline-block;
        margin-left: 6px;
        padding: 2px 10px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
        background: #fef3c7;
        color: #92400e;
        vertical-align: middle;
    }

    .dark .ch-dash-code {
        background: rgba(245, 158, 11, 0.18);
        color: #fcd34d;
    }

    .ch-dash-meta {
        margin: 0;
        font-size: 14px;
        color: #4b5563;
    }

    .dark .ch-dash-meta {
        color: #9ca3af;
    }

    .ch-dash-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }

    .ch-dash-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 18px;
        border-radius: 10px;
        background: #d97706;
        color: #ffffff !important;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        border: none;
        cursor: pointer;
        box-shadow: 0 1px 3px rgba(217, 119, 6, 0.35);
        transition: background 0.15s ease;
    }

    .ch-dash-btn-primary:hover {
        background: #b45309;
    }

    .ch-dash-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 9px 16px;
        border-radius: 10px;
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #1f2937 !important;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.15s ease;
    }

    .ch-dash-btn-secondary:hover {
        background: #f9fafb;
    }

    .dark .ch-dash-btn-secondary {
        background: #1f2937;
        border-color: rgba(255, 255, 255, 0.15);
        color: #f3f4f6 !important;
    }

    .ch-camp-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
        margin-top: 20px;
    }

    @media (min-width: 768px) {
        .ch-camp-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .ch-camp-item {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 16px;
    }

    .dark .ch-camp-item {
        background: #111827;
        border-color: rgba(255, 255, 255, 0.12);
    }

    .ch-camp-title {
        margin: 0 0 6px;
        font-size: 16px;
        font-weight: 700;
        color: #111827;
    }

    .dark .ch-camp-title {
        color: #f9fafb;
    }

    .ch-camp-desc {
        margin: 0;
        font-size: 13px;
        line-height: 1.5;
        color: #4b5563;
    }

    .dark .ch-camp-desc {
        color: #9ca3af;
    }

    .ch-badge-entry {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        background: #fef3c7;
        color: #92400e;
    }

    .ch-badge-readonly {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        background: #e5e7eb;
        color: #374151;
    }

    .ch-badge-pending {
        display: inline-block;
        padding: 2px 9px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        background: #fee2e2;
        color: #991b1b;
    }

    .ch-link-btn {
        background: none;
        border: none;
        padding: 0;
        font-weight: 700;
        color: #d97706;
        text-decoration: underline;
        cursor: pointer;
    }

    .ch-tabs {
        display: flex;
        gap: 8px;
        border-bottom: 1px solid #e5e7eb;
        padding-bottom: 12px;
        margin-bottom: 16px;
    }

    .dark .ch-tabs {
        border-color: rgba(255, 255, 255, 0.12);
    }

    .ch-tab-btn {
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid transparent;
        background: transparent;
        color: #4b5563;
        cursor: pointer;
    }

    .dark .ch-tab-btn {
        color: #9ca3af;
    }

    .ch-tab-active {
        background: #fef3c7;
        color: #92400e;
        border-color: #fcd34d;
    }

    .dark .ch-tab-active {
        background: rgba(245, 158, 11, 0.2);
        color: #fcd34d;
        border-color: rgba(245, 158, 11, 0.4);
    }

    .ch-form-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }

    @media (min-width: 640px) {
        .ch-form-grid-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .ch-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 4px;
        color: #374151;
    }

    .dark .ch-label {
        color: #d1d5db;
    }

    .ch-input {
        width: 100%;
        padding: 8px 12px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #111827;
        font-size: 13px;
    }

    .dark .ch-input {
        background: #1f2937;
        border-color: rgba(255, 255, 255, 0.15);
        color: #f9fafb;
    }

    .ch-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        text-align: left;
    }

    .ch-table th {
        padding: 10px 12px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #6b7280;
        background: #f9fafb;
        border-bottom: 1px solid #e5e7eb;
    }

    .dark .ch-table th {
        background: #1f2937;
        color: #9ca3af;
        border-bottom-color: rgba(255, 255, 255, 0.1);
    }

    .ch-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #f3f4f6;
        color: #111827;
    }

    .dark .ch-table td {
        border-bottom-color: rgba(255, 255, 255, 0.06);
        color: #e5e7eb;
    }

    .ch-pill-ok {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 600;
        background: #dcfce7;
        color: #166534;
    }

    .ch-pill-wait {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 600;
        background: #fef3c7;
        color: #92400e;
    }
</style>