# GitHub — Repository anlegen

## Voraussetzung

- GitHub-Konto mit Rechten zum Anlegen von Repositories
- [GitHub CLI](https://cli.github.com/) (`gh`) optional

## Variante A — mit GitHub CLI

```bash
cd Demeda-Connector
git init
git add .
git commit -m "Initial commit: Demeda-Connector (Moses-Connector-Erweiterungen)"

gh auth login
gh repo create Demeda-Connector --public --source=. --remote=origin --push
```

Organisation statt persönlichem Konto:

```bash
gh repo create demeda/Demeda-Connector --public --source=. --remote=origin --push
```

## Variante B — manuell

1. Auf GitHub: **New repository** → Name `Demeda-Connector`
2. Lokal:

```bash
cd Demeda-Connector
git init
git add .
git commit -m "Initial commit: Demeda-Connector"
git branch -M main
git remote add origin git@github.com:cmoegele/Demeda-Connector.git
git push -u origin main
```

## Nach dem Push

- README-Platzhalter `<ORG>` durch die echte Organisation ersetzen
- Repository-Beschreibung: *Stud.IP Moses-Connector mit Kiosk, CSV-Import und Demeda-Erweiterungen*
- Topics: `studip`, `moses`, `university`, `php`

## CI (optional, später)

- PHP Syntax-Check in GitHub Actions
- Keine Secrets im Repository (nur `DB_STUDIP_PASSWORD` per Umgebung)
