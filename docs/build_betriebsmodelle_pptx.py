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
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import MSO_ANCHOR, PP_ALIGN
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
ORANGE = RGBColor(0xEF, 0x7D, 0x00)
ORANGE_BG = RGBColor(0xFD, 0xED, 0xE0)
MED = RGBColor(0x3C, 0x56, 0x97)  # Fakultätsfarbe Medizin
MED_BG = RGBColor(0xC5, 0xCC, 0xE0)
FONT = "Barlow"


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


def fill_shape(shape, color, *, line_color=None, line_width=Pt(1.5)) -> None:
    shape.fill.solid()
    shape.fill.fore_color.rgb = color
    if line_color:
        shape.line.color.rgb = line_color
        shape.line.width = line_width
    else:
        shape.line.fill.background()


def round_box(slide, left, top, width, height, fill, *, line_color=None):
    shape = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, left, top, width, height)
    fill_shape(shape, fill, line_color=line_color, line_width=Pt(2) if line_color else Pt(0))
    try:
        shape.adjustments[0] = 0.06
    except Exception:
        pass
    return shape


def add_labeled_box(
    slide,
    left,
    top,
    width,
    height,
    title,
    lines,
    *,
    fill,
    line_color,
    title_color,
    body_color=INK,
    footer=None,
    footer_color=None,
):
    """Großer Block mit Überschrift, inneren Kästchen und optionalem Footer."""
    outer = round_box(slide, left, top, width, height, fill, line_color=line_color)
    pad = Inches(0.18)
    inner_w = width - pad * 2

    tb = slide.shapes.add_textbox(left + pad, top + Inches(0.12), inner_w, Inches(0.35))
    tf = tb.text_frame
    tf.word_wrap = True
    p = tf.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    r = p.add_run()
    r.text = title
    r.font.name = FONT
    r.font.size = Pt(14)
    r.font.bold = True
    r.font.color.rgb = title_color

    y = top + Inches(0.55)
    for headline, sub in lines:
        box_h = Inches(0.72)
        inner = round_box(slide, left + pad, y, inner_w, box_h, WHITE, line_color=line_color)
        inner.line.width = Pt(1.25)
        ib = slide.shapes.add_textbox(left + pad + Inches(0.12), y + Inches(0.08), inner_w - Inches(0.24), box_h - Inches(0.12))
        itf = ib.text_frame
        itf.word_wrap = True
        p1 = itf.paragraphs[0]
        p1.alignment = PP_ALIGN.CENTER
        r1 = p1.add_run()
        r1.text = headline
        r1.font.name = FONT
        r1.font.size = Pt(11)
        r1.font.bold = True
        r1.font.color.rgb = body_color
        if sub:
            p2 = itf.add_paragraph()
            p2.alignment = PP_ALIGN.CENTER
            r2 = p2.add_run()
            r2.text = sub
            r2.font.name = FONT
            r2.font.size = Pt(9)
            r2.font.color.rgb = body_color
        y += box_h + Inches(0.12)

    if footer:
        fb = slide.shapes.add_textbox(left + pad, top + height - Inches(0.38), inner_w, Inches(0.28))
        fp = fb.text_frame.paragraphs[0]
        fp.alignment = PP_ALIGN.CENTER
        fr = fp.add_run()
        fr.text = footer
        fr.font.name = FONT
        fr.font.size = Pt(9)
        fr.font.bold = True
        fr.font.color.rgb = footer_color or title_color

    return outer


def add_center_block(slide, left, top, width, height, eyebrow, title, lines, footer):
    """Voller Lila-Block (Server-Schicht)."""
    round_box(slide, left, top, width, height, PURPLE)
    pad = Inches(0.22)
    inner_w = width - pad * 2

    eb = slide.shapes.add_textbox(left + pad, top + Inches(0.18), inner_w, Inches(0.25))
    ep = eb.text_frame.paragraphs[0]
    ep.alignment = PP_ALIGN.CENTER
    er = ep.add_run()
    er.text = eyebrow
    er.font.name = FONT
    er.font.size = Pt(9)
    er.font.color.rgb = ACCENT4

    tb = slide.shapes.add_textbox(left + pad, top + Inches(0.48), inner_w, Inches(0.55))
    tp = tb.text_frame.paragraphs[0]
    tp.alignment = PP_ALIGN.CENTER
    tr = tp.add_run()
    tr.text = title
    tr.font.name = FONT
    tr.font.size = Pt(16)
    tr.font.bold = True
    tr.font.color.rgb = WHITE

    y = top + Inches(1.15)
    for line in lines:
        lb = slide.shapes.add_textbox(left + pad, y, inner_w, Inches(0.22))
        lp = lb.text_frame.paragraphs[0]
        lp.alignment = PP_ALIGN.CENTER
        lr = lp.add_run()
        lr.text = line
        lr.font.name = FONT
        lr.font.size = Pt(10)
        lr.font.color.rgb = WHITE
        y += Inches(0.24)

    fb = slide.shapes.add_textbox(left + pad, top + height - Inches(0.38), inner_w, Inches(0.28))
    fp = fb.text_frame.paragraphs[0]
    fp.alignment = PP_ALIGN.CENTER
    fr = fp.add_run()
    fr.text = footer
    fr.font.name = FONT
    fr.font.size = Pt(8)
    fr.font.color.rgb = ACCENT4


def add_connector(slide, x1, x2, y, color) -> None:
    bar = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, x1, y, x2 - x1, Pt(3))
    fill_shape(bar, color)


def add_legend_row(slide, left, top, width, badge, badge_fill, text, *, highlight=False) -> None:
    h = Inches(0.38)
    if highlight:
        round_box(slide, left, top, width, h, SOFT, line_color=PURPLE)
    badge_w = Inches(0.42)
    round_box(slide, left, top + Inches(0.05), badge_w, Inches(0.28), badge_fill)
    bb = slide.shapes.add_textbox(left, top + Inches(0.05), badge_w, Inches(0.28))
    bp = bb.text_frame.paragraphs[0]
    bp.alignment = PP_ALIGN.CENTER
    br = bp.add_run()
    br.text = badge
    br.font.name = FONT
    br.font.size = Pt(11)
    br.font.bold = True
    br.font.color.rgb = WHITE

    tb = slide.shapes.add_textbox(left + Inches(0.52), top + Inches(0.04), width - Inches(0.55), h)
    tf = tb.text_frame
    tf.word_wrap = True
    tf.vertical_anchor = MSO_ANCHOR.MIDDLE
    p = tf.paragraphs[0]
    r = p.add_run()
    r.text = text
    r.font.name = FONT
    r.font.size = Pt(10)
    r.font.color.rgb = INK
    if highlight:
        r.font.bold = True


def add_betriebsmodelle_diagram(slide) -> None:
    """Drei-Schichten-Grafik + Legende A/B/C (angelehnt an Architektur-Skizze)."""
    body = ph(slide, 1)
    if body is not None:
        set_single(body, "")

    top = Inches(2.0)
    h = Inches(2.95)
    w = Inches(3.55)
    gap = Inches(0.38)
    x1 = Inches(0.79)
    x2 = x1 + w + gap
    x3 = x2 + w + gap
    mid_y = top + h / 2

    add_labeled_box(
        slide,
        x1,
        top,
        w,
        h,
        "Fach & Anwendung",
        [
            ("Display-Software", "Raumplan · Temporärbuchung"),
            ("Schnittstellen", "Moses · Digicampus"),
        ],
        fill=MED_BG,
        line_color=MED,
        title_color=MED,
        footer="Medizinische Fakultät",
        footer_color=MED,
    )
    add_connector(slide, x1 + w, x2, mid_y, MED)
    add_center_block(
        slide,
        x2,
        top,
        w,
        h,
        "RZ · verbindlich",
        "Netz & Infrastruktur",
        ["VLAN · Firewall · PoE", "Zugang Medizinnetz", "Verkabelung / Anbindung"],
        "in allen Modellen A / B / C",
    )
    add_connector(slide, x2 + w, x3, mid_y, ORANGE)
    add_labeled_box(
        slide,
        x3,
        top,
        w,
        h,
        "Endgeräte",
        [
            ("Türschilder LGB", "2–3 Geräte Pilot"),
            ("Hardware", "Android bevorzugt · PoE"),
        ],
        fill=ORANGE_BG,
        line_color=ORANGE,
        title_color=ORANGE,
        footer="Leitstelle = Unterschied A/B/C",
        footer_color=ORANGE,
    )

    # Layer-Legende (Farben der Schichten)
    leg_y = Inches(5.15)
    lx = Inches(0.79)
    for color, label, xoff in [
        (MED, "Fach / Anwendung", 0),
        (PURPLE, "Netz (RZ)", Inches(2.35)),
        (ORANGE, "Endgeräte", Inches(4.35)),
    ]:
        sq = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, lx + xoff, leg_y, Inches(0.18), Inches(0.18))
        fill_shape(sq, color)
        lb = slide.shapes.add_textbox(lx + xoff + Inches(0.24), leg_y - Inches(0.02), Inches(1.9), Inches(0.22))
        lr = lb.text_frame.paragraphs[0].add_run()
        lr.text = label
        lr.font.name = FONT
        lr.font.size = Pt(9)
        lr.font.color.rgb = INK

    # Modell-Legende A / B / C
    row_y = Inches(5.45)
    row_w = Inches(11.75)
    add_legend_row(
        slide,
        lx,
        row_y,
        row_w,
        "A",
        MED,
        "iPad — MDM denkbar · PoE kritisch · höhere Kosten (~900 €)",
    )
    add_legend_row(
        slide,
        lx,
        row_y + Inches(0.42),
        row_w,
        "B",
        ORANGE,
        "Android — ohne Akku / natives PoE · günstiger",
    )
    add_legend_row(
        slide,
        lx,
        row_y + Inches(0.84),
        row_w,
        "C",
        PURPLE,
        "Hybrid (Pilot-Empfehlung) — Netz RZ · eine Leitstelle für Endgeräte · Android ohne Akku bevorzugt",
        highlight=True,
    )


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

    # --- 6 Betriebsmodelle (Grafik statt Tabelle) ---
    slide = prs.slides.add_slide(layout_by_name(prs, "Ein Inhalt"))
    set_single(ph(slide, 0), "Mögliche Betriebsmodelle")
    set_single(
        ph(slide, 13),
        "Gemeinsame Architektur. Offen: Gerätepfad und eine Leitstelle für die Endgeräte (RZ oder Abtlg. V).",
    )
    set_footer(slide)
    add_betriebsmodelle_diagram(slide)

    # --- 7 Beschluss ---
    slide = prs.slides.add_slide(layout_by_name(prs, "Ein Inhalt"))
    set_single(ph(slide, 0), "Pilot und Beschlussvorschlag")
    set_single(ph(slide, 13), "Investition jetzt nur für 2–3 Testgeräte — kein Voll-Rollout.")
    set_footer(slide)
    set_numbered(
        ph(slide, 1),
        [
            "Leitstelle für die Endgeräte festlegen (RZ oder Abtlg. V).",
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
