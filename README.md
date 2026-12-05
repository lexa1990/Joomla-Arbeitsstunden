# Arbeitsstunden für Joomla 6

Installierbare Joomla-Komponente für die Erfassung und Anzeige von Arbeitsstunden. Sie verwendet die bestehenden Joomla-Benutzer und die Joomla-ACL-Berechtigungen.

## Installation

1. Installieren Sie `com_arbeitsstunden.zip` im Joomla-Backend unter **System → Installieren → Erweiterungen**.
2. Legen Sie die benötigten Joomla-Benutzergruppen an und ordnen Sie ihnen die Benutzer zu.
3. Öffnen Sie **Komponenten → Arbeitsstunden → Optionen → Berechtigungen** und weisen Sie jeder Gruppe die gewünschten Rechte zu.
4. Erstellen Sie einen Menüeintrag unter **Menüs → [Ihr Menü] → Neu** und wählen Sie den Menüeintragstyp **Arbeitsstunden**.

## Beispiel für Gruppenrechte

| Gruppe | Rechte |
| --- | --- |
| Administratoren | Alle Rechte; Super Users besitzen diese standardmäßig. |
| Arbeitsstunden-Beauftragte | **Komponente verwalten** und **Einträge für alle Benutzer erfassen und verwalten**. |
| Mitglieder | **Arbeitsstunden ansehen**. Sie sehen nur ihre eigenen Einträge und Jahressummen. |
| Vorstände | **Arbeitsstunden ansehen** und **Jahressummen aller Benutzer einsehen**. Sie sehen Einzeleinträge ausschließlich für sich selbst. |

Die Berechtigung `core.view` erlaubt den Seitenaufruf; die Einträge bleiben nach Benutzer gefiltert. Auch wenn sie für die Gruppe „Public“ erlaubt ist, erhalten Gäste keine fremden Datensätze. Die komponentenspezifischen Rechte erscheinen in den Joomla-Komponentenberechtigungen. „Jahressummen aller Benutzer einsehen“ sollte nur der Vorstandsgruppe erlaubt sein. Die Beauftragten-Berechtigung zum Backend-Zugriff (`core.manage`) ist zusätzlich zur Eintragsverwaltung erforderlich.

## Erfasste Daten

Ein Eintrag enthält Benutzer, Datum, Arbeitsstunden und eine optionale Notiz. Stundenwerte werden serverseitig auf den Bereich 0 bis 24 geprüft. Die Ansichten zeigen außerdem Jahressummen pro Benutzer; Mitglieder sehen nur ihre eigenen Summen. Die Eintragsübersicht ist auf 50 Einträge pro Seite begrenzt.

Berücksichtigt werden ausschließlich Benutzer, die direkt der Joomla-Benutzergruppe „Mitglieder“ zugeordnet sind. Nur diese Benutzer können für Arbeitsstunden ausgewählt und gespeichert werden; Einträge, Jahressummen, Befreiungen und Abrechnungen außerhalb dieser Gruppe werden nicht angezeigt. Bestehende Datensätze bleiben in der Datenbank erhalten.

Das Installationsarchiv `com_arbeitsstunden.zip` enthält `com_arbeitsstunden.xml` direkt in der Archivwurzel.

Bei einem Update einer älteren Installation bleibt deren bisherige Datenbankspalte für Überstunden unbenutzt erhalten; bestehende Arbeitsstunden-Daten bleiben erhalten.

## Jahresübersicht, Befreiungen und Abrechnung

- Die Übersicht kann nach Kalenderjahr gefiltert werden.
- In den Komponentenoptionen können die jährlichen Sollstunden und die Kosten je fehlender Stunde festgelegt werden.
- Befreiungen werden für einzelne Joomla-Benutzer in der Backend-Übersicht verwaltet.
- Altersbefreiungen lassen sich in den Komponentenoptionen für Benutzer unter und über festgelegten Altersgrenzen aktivieren. Grundlage ist das Joomla-Benutzerfeld `geburtsdatum`; das Alter wird am 31. Dezember des ausgewählten Jahres berechnet. Der Wert `0` deaktiviert die jeweilige Altersgrenze, fehlende Geburtsdaten lösen keine automatische Befreiung aus. Manuelle Befreiungen bleiben davon unabhängig bestehen.
- Mitglieder mit der Berechtigung „Abrechnung für Mitglieder markieren“ können alle Jahressummen sehen und den Abrechnungsstatus pro Benutzer und Jahr umschalten. Joomla-Administratoren können dies ebenfalls.
- Mitglieder, Vorstand und Eintragsverwalter sehen den Abrechnungsstatus. Für ein bereits abgerechnetes Benutzerjahr können nur Joomla-Administratoren weitere Einträge anlegen.
- Die Berechtigungen werden in **Komponenten → Arbeitsstunden → Optionen → Berechtigungen** für die gewünschten Gruppen, einschließlich „Public“, konfiguriert.
- „Public“ und „Registered“ sind Joomla-Elterngruppen. Für sie sollten Berechtigungen auf **Vererbt** stehen, wenn Untergruppen eigene Rechte erhalten sollen. Ein explizites „Nicht erlaubt“ auf einer Elterngruppe sperrt deren Untergruppen ebenfalls.
- Ab Version 1.4.5 werden geerbte Berechtigungen beim Speichern korrekt verarbeitet und nicht mehr in explizite Verweigerungen umgewandelt.

## Updates

Die Komponente registriert den Joomla-Erweiterungs-Updatefeed unter `updates.xml`.
Joomla kann dort neue Versionen erkennen und aus dem GitHub-Release installieren.
Für jedes Update muss die Versionsnummer in `com_arbeitsstunden.xml` erhöht und
ein passender Tag im Format `vMAJOR.MINOR.PATCH` gepusht werden. Der GitHub-Workflow
erstellt dann das Installationsarchiv, veröffentlicht das Release und aktualisiert
den Feed samt SHA-256-Prüfsumme. Das Repository benötigt dafür die Berechtigung
**Read and write permissions** für GitHub Actions.

Die lokale Datei `zugangsdaten.txt` ist durch `.gitignore` ausgeschlossen und darf
nicht in das öffentliche Repository hochgeladen werden.

Bei Installationen vor Version 1.4.2 muss zunächst eine Version ab 1.4.2 manuell
installiert werden, damit Joomla den Update-Server registriert. Danach werden
neue Versionen über **System → Update → Erweiterungen** angeboten.
