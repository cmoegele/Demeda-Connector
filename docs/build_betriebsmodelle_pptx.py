#!/usr/bin/env python3
"""
Digitale Türschilder — Betriebsmodelle
Baut die GL-Präsentation auf dem offiziellen uniA-Folienmaster (POTX) auf.

Quellen:
  - docs/PPT Vorlage Folienmaster - Deutsch.potx
  - docs/Powerpoint Guidelines and How Tos.pdf (April 2026)
  - docs/UNI-A-Logo-RGB_MED_Schutzraum.png
"""
from __future__ import annotations

import zipfile
from datetime import date
from pathlib import Path

from lxml import etree
from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.oxml.ns import qn
from pptx.util import Inches, Emu, Pt

DOCS = Path(__file__).resolve().parent
POTX = DOCS / "PPT Vorlage Folienmaster - Deutsch.potx"
OUT = DOCS / "praesentation-tuerdisplays-betriebsmodelle.pptx"
TMP = Path("/tmp/unia_gl_build.pptx")

UNI_TABLE_STYLE = "{90B7C33E-B3DF-4F67-93CD-F8DFB2F92803}"
FOOTER = "Digitale Türschilder · Betriebsmodelle"
TODAY = date.today().strftime("%d.%m.%Y")
AUDIENCE = "Medizinische Fakultät · RZ · Abtlg. V"

# Designfarben Uni allgemein (Guidelines S. 6)
PURPLE = RGBColor(0x3C, 0x26, 0x73)
ACCENT4 = RGBColor(0xDB, 0xBF, 0xDD)  # 4. Farbe — Grundform Rechteck
SOFT = RGBColor(0xED, 0xDE, 0xEE)
INK = RGBColor(0x00, 0x00, 0x00)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)


def potx_to_pptx(src: Path, dst: Path) -> None:
    """POTX → PPTX (Content-Type), damit python-pptx die Datei öffnet."""
    dst.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(src, "r") as zin, zipfile.ZipFile(dst, "w", zipfile.ZIP_DEFLATED) as zout:
        for item in zin.infolist():
            data = zin.read(item.filename)
            if item.filename == "[Content_Types].xml":
                data = data.replace(
                    b"presentationml.template.main+xml",
                    b"presentationml.presentation.main+xml",
                )
            zout.writestr(item, data)


def delete_all_slides(prs: Presentation) -> None:
    sld_id_lst = prs.slides._sldIdLst
    for sld_id in list(sld_id_lst):
        r_id = sld_id.get(qn("r:id"))
        prs.part.drop_rel(r_id)
        sld_id_lst.remove(sld_id)


def layout_by_name(prs: Presentation, name: str):
    for layout in prs.slide_layouts:
        if layout.name == name:
            return layout
    raise KeyError(f"Layout nicht gefunden: {name!r}")


def ph(slide, idx: int):
    for shape in slide.placeholders:
        if shape.placeholder_format.idx == idx:
            return shape
    return None


def set_single(shape, text: str) -> None:
    if shape is None:
        return
    tf = shape.text_frame
    tf.clear()
    p = tf.paragraphs[0]
    run = p.add_run()
    run.text = text


def set_multiline(shape, lines: list[str], *, level: int = 0) -> None:
    """Fließtext ohne Bullet (Guideline-Standardebene)."""
    if shape is None:
        return
    tf = shape.text_frame
    tf.clear()
    first = True
    for line in lines:
        p = tf.paragraphs[0] if first else tf.add_paragraph()
        first = False
        p.level = level
        run = p.add_run()
        run.text = line


def set_bullets(shape, items: list[str], *, start_level: int = 1) -> None:
    """Bullet-Ebene laut Guideline: 1× erhöhen = Bullet."""
    if shape is None:
        return
    tf = shape.text_frame
    tf.clear()
    first = True
    for item in items:
        p = tf.paragraphs[0] if first else tf.add_paragraph()
        first = False
        p.level = start_level
        run = p.add_run()
        run.text = item


def set_numbered(shape, items: list[str]) -> None:
    if shape is None:
        return
    tf = shape.text_frame
    tf.clear()
    first = True
    for i, item in enumerate(items, 1):
        p = tf.paragraphs[0] if first else tf.add_paragraph()
        first = False
        p.level = 0
        run = p.add_run()
        run.text = f"{i}.  {item}"


def set_footer(slide, text: str = FOOTER) -> None:
    footer = ph(slide, 11)
    if footer is not None:
        set_single(footer, text)


def apply_table_style(table) -> None:
    tbl = table._tbl
    tbl_pr = tbl.tblPr
    if tbl_pr is None:
        tbl_pr = etree.SubElement(tbl, qn("a:tblPr"))
    # remove existing style id
    for child in list(tbl_pr):
        if child.tag == qn("a:tableStyleId"):
            tbl_pr.remove(child)
    style = etree.SubElement(tbl_pr, qn("a:tableStyleId"))
    style.text = UNI_TABLE_STYLE


def fill_table(table, headers: list[str], rows: list[list[str]]) -> None:
    apply_table_style(table)
    for c, h in enumerate(headers):
        cell = table.cell(0, c)
        cell.text = h
        for p in cell.text_frame.paragraphs:
            for r in p.runs:
                r.font.bold = True
                r.font.size = Pt(12)
                r.font.name = "Barlow"
                r.font.color.rgb = INK
    for ri, row in enumerate(rows, 1):
        for c, val in enumerate(row):
            cell = table.cell(ri, c)
            cell.text = val
            for p in cell.text_frame.paragraphs:
                for r in p.runs:
                    r.font.size = Pt(12)
                    r.font.name = "Barlow"
                    r.font.color.rgb = INK
                    r.font.bold = c == 0


def add_table_in_body(slide, headers, rows, *, left=None, top=None, width=None, height=None):
    body = ph(slide, 1)
    # Place table inside content area (2 cm margins / placeholder bounds)
    left = left or body.left
    top = top or body.top
    width = width or body.width
    height = height or Emu(int(body.height * 0.85))
    shape = slide.shapes.add_table(len(rows) + 1, len(headers), left, top, width, height)
    fill_table(shape.table, headers, rows)
    # Clear body placeholder text so it doesn't show through
    set_single(body, "")
    return shape


def build() -> None:
    if not POTX.is_file():
        raise SystemExit(f"Folienmaster fehlt: {POTX}")

    potx_to_pptx(POTX, TMP)
    prs = Presentation(str(TMP))
    delete_all_slides(prs)

    # --- 1 Titelfolie ---
    slide = prs.slides.add_slide(layout_by_name(prs, "Titelfolie festes Grafikelement"))
    set_single(ph(slide, 0), "Digitale Türschilder")
    sub = ph(slide, 1)
    if sub is not None:
        tf = sub.text_frame
        tf.clear()
        lines = [
            "Betriebsmodelle und Pilotentscheidung",
            "",
            AUDIENCE,
            f"Christian Mögele  ·  {TODAY}",
        ]
        first = True
        for line in lines:
            p = tf.paragraphs[0] if first else tf.add_paragraph()
            first = False
            run = p.add_run()
            run.text = line
    # Fakultätszeile oben (Platzhalter)
    set_single(ph(slide, 11), "Medizinische Fakultät")

    # --- 2 Agenda ---
    slide = prs.slides.add_slide(layout_by_name(prs, "Agenda"))
    set_single(ph(slide, 0), "Agenda")
    set_footer(slide)
    # Nummernspalte + Punkte
    nums = ph(slide, 13)
    points = ph(slide, 14)
    set_multiline(nums, ["01", "02", "03", "04", "05"])
    set_multiline(
        points,
        [
            "Ausgangslage und Ziel der Sitzung",
            "Hardware: iPad versus Android",
            "Betriebsschichten und Zuständigkeiten",
            "Betriebsmodelle A / B / C",
            "Pilot und Beschlussvorschlag",
        ],
    )

    # --- 3 Ausgangslage (Zwei Texte) ---
    slide = prs.slides.add_slide(layout_by_name(prs, "Zwei Texte"))
    set_single(ph(slide, 0), "Ausgangslage und Ziel")
    set_single(
        ph(slide, 13),
        "Digitale Türschilder waren originärer Bestandteil des Bauprojekts LGB. "
        "Software und Schnittstellen sind weitgehend ausgearbeitet — offen sind Zuständigkeiten und Betriebsmodell.",
    )
    set_footer(slide)
    set_single(ph(slide, 15), "Bereits vorhanden")
    set_bullets(
        ph(slide, 17),
        [
            "Raumbezogene Stundenplan-Darstellung",
            "Anbindung Moses / Digicampus (Test)",
            "Temporärbuchung freier Slots (lokal)",
        ],
    )
    set_single(ph(slide, 19), "Heute entscheiden")
    set_bullets(
        ph(slide, 18),
        [
            "Leitstelle für die Endgeräte",
            "Gerätepfad (iPad vs. Android)",
            "Freigabe Pilot mit 2–3 Testgeräten",
        ],
    )

    # --- 4 Hardware (plus minus) ---
    slide = prs.slides.add_slide(layout_by_name(prs, "plus minus"))
    set_single(ph(slide, 0), "Hardware: iPad versus Android")
    set_single(
        ph(slide, 13),
        "Für Dauerbetrieb am Türschild entscheidend: Akku / Brandschutz und zuverlässige PoE-Versorgung.",
    )
    set_footer(slide)
    # Links = Plus (Android), Rechts = Minus (iPad) — +/−-Zeichen sitzen im Layout
    def plus_minus_col(shape, heading: str, items: list[str]) -> None:
        if shape is None:
            return
        tf = shape.text_frame
        tf.clear()
        p = tf.paragraphs[0]
        p.level = 4  # Zwischenüberschrift (Guideline)
        p.add_run().text = heading
        for item in items:
            p = tf.add_paragraph()
            p.level = 1
            p.add_run().text = item

    plus_minus_col(
        ph(slide, 1),
        "Android",
        [
            "Geräte ohne Akku verfügbar",
            "Nativer PoE-Support (Strom und Netz über ein Kabel)",
            "Günstiger; Wartung über bestehenden Rahmenvertrag denkbar",
        ],
    )
    plus_minus_col(
        ph(slide, 14),
        "iPad",
        [
            "Eingebauter Akku: potenzielles Brandschutzthema bei Wandmontage",
            "Keine zuverlässigen PoE-Lade-/Netzadapter",
            "Höhere Stückkosten (ca. 2–3×); MDM denkbar, Zuständigkeit offen",
        ],
    )

    # --- 5 Betriebsschichten ---
    slide = prs.slides.add_slide(layout_by_name(prs, "Ein Inhalt"))
    set_single(ph(slide, 0), "Betriebsschichten")
    set_single(
        ph(slide, 13),
        "Zuständigkeit muss je Schicht klar sein — insbesondere bei den Endgeräten.",
    )
    set_footer(slide)
    add_table_in_body(
        slide,
        ["Schicht", "Inhalt", "Typische Zuständigkeit"],
        [
            ["Fach / Inhalt", "Raumbelegung, Buchungsregeln, Pilot-Feedback", "Medizinische Fakultät"],
            ["Anwendung & Schnittstelle", "Display-Software, Backend, Server (Pilot)", "Med. Fakultät (Übergabe später)"],
            ["Netzwerk", "Zugang, VLAN, Firewall, PoE / Verkabelung", "RZ"],
            ["Endgerät", "Gerät, Updates, Montage, Ersatz", "RZ oder Abtlg. V — eine Leitstelle"],
        ],
    )

    # --- 6 Betriebsmodelle ---
    slide = prs.slides.add_slide(layout_by_name(prs, "Ein Inhalt"))
    set_single(ph(slide, 0), "Mögliche Betriebsmodelle")
    set_single(
        ph(slide, 13),
        "Empfehlung Pilot: Modell C — Netz beim RZ, eine Leitstelle für Endgeräte, bevorzugt Android ohne Akku mit nativem PoE.",
    )
    set_footer(slide)
    add_table_in_body(
        slide,
        ["", "A · RZ / iPad", "B · Abtlg. V / Android", "C · Hybrid"],
        [
            ["Endgerät", "RZ (MDM)", "Abtlg. V (+ Wartungsvertrag)", "eine Leitstelle festlegen"],
            ["Netz", "RZ", "RZ (Koordination nötig)", "RZ verbindlich"],
            ["Akku / PoE", "kritisch", "ohne Akku / natives PoE", "je nach Gerät"],
            ["Kosten Pilot", "höher (~900 €)", "niedriger", "je nach Gerät"],
            ["Voraussetzung", "RZ übernimmt Endgeräte", "Abtlg. V übernimmt Endgeräte", "klare Leitstelle + RZ-Netz"],
        ],
        height=Emu(int(Inches(4.2))),
    )

    # --- 7 Beschluss ---
    slide = prs.slides.add_slide(layout_by_name(prs, "Ein Inhalt"))
    set_single(ph(slide, 0), "Pilot und Beschlussvorschlag")
    set_single(ph(slide, 13), "Investition jetzt nur für 2–3 Testgeräte — kein Voll-Rollout.")
    set_footer(slide)
    set_numbered(
        ph(slide, 1),
        [
            "Leitstelle Endgeräte festlegen: RZ oder Abtlg. V.",
            "Netzwerk und Zugang obliegen dem RZ; Anbindung der Pilotgeräte wird unterstützt.",
            "Pilot: 2–3 Geräte (bevorzugt Android ohne Akku / natives PoE) zur internen Erprobung.",
            "Nach Auswertung: Entscheidung zu Produktivbetrieb, SLA und ggf. Rollout.",
        ],
    )

    # --- 8 Schlussfolie ---
    slide = prs.slides.add_slide(layout_by_name(prs, "Schlussfolie"))
    set_single(ph(slide, 0), "Fragen und Abstimmung")
    sub = ph(slide, 1)
    if sub is not None:
        tf = sub.text_frame
        tf.clear()
        for i, line in enumerate(
            [
                "Leitstelle Endgeräte — und welcher Gerätepfad für den Pilot?",
                "",
                "Christian Mögele",
                "Medizinische Fakultät",
                "Universität Augsburg",
            ]
        ):
            p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
            run = p.add_run()
            run.text = line

    prs.save(str(OUT))
    print(f"Wrote {OUT} ({len(prs.slides)} slides, master-basiert)")


if __name__ == "__main__":
    build()
