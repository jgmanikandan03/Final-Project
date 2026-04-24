# Final Year Project Demo Pack

## Architecture

```mermaid
flowchart LR
  UserRoles[PatientDoctorAdmin] --> PortalPages[PHPPanelsAndPortal]
  PortalPages --> CoreData[appointmenttb_prestb_reportstb]
  PortalPages --> OpsData[queue_reminders_recovery]
  PortalPages --> AnalyticsData[kpi_alerts_feedback]
  CoreData --> AnalyticsData
  OpsData --> AnalyticsData
  AnalyticsData --> CommandCenter[admin-insights.php]
```

## Demo Script

1. Patient logs in and books an appointment in `admin-panel.php`.
2. Doctor opens `doctor-panel.php`, updates queue status and sets meet link.
3. Admin opens `admin-insights.php` to view KPIs, export reports, and alerts.
4. Patient opens `patient-portal.php` to view timeline, reports, and submit feedback.

## Test Checklist

- CSRF validation works for login and critical POST forms.
- RBAC blocks unauthorized access to admin/doctor/patient panels.
- Queue status updates persist.
- Reminder and no-show recovery records are generated.
- CSV/PDF export works from admin insights.

## Before/After Metrics Template

- No-show rate: ___% -> ___%
- Collection rate: ___% -> ___%
- Reporting prep time: ___ min -> ___ min
- Average patient feedback: ___ / 5

