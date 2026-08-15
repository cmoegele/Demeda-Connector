#!/usr/bin/env python3
"""Kurze MED-CI-Präsentation: Digitale Türschilder — Betriebsmodelle."""
from __future__ import annotations

from datetime import date
from pathlib import Path

from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import PP_ALIGN
from pptx.util import Inches, Pt

PURPLE = RGBColor(0x4B, 0x2E, 0x83)
LAVENDER = RGBColor(0xEA, 0xE3, 0xF1)
LAVENDER_SOFT = RGBColor(0xF4, 0xF0, 0xF8)
INK = RGBColor(0x2A, 0x2A, 0x2A)
MUTED = RGBColor(0x5A, 0x5A, 0x5A)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)
FOOTER = RGBColor(0x9A, 0x9A, 0x9A)

OUT = Path(__file__).resolve().parent / "praesentation-tuerdisplays-betriebsmodelle.pptx"
TODAY = date.today().strftime("%d.%m.%Y")
AUDIENCE = "Medizinische Fakultät · RZ · Abtlg. V"


def set_run(run, text, size=18, bold=False, color=INK):
    run.text = text
    run.font.size = Pt(size)
    run.font.bold = bold
    run.font.color.rgb = color
    run.font.name = "Calibri"


def ensure_run(p):
    return p.runs[0] if p.runs else p.add_run()


def fill_shape(shape, color):
    shape.fill.solid()
    shape.fill.fore_color.rgb = color
    shape.line.fill.background()


def blank(prs):
    return prs.slides.add_slide(prs.slide_layouts[6])


def footer(slide, page):
    logo = slide.shapes.add_textbox(Inches(0.55), Inches(7.05), Inches(3.8), Inches(0.35))
    set_run(ensure_run(logo.text_frame.paragraphs[0]), "uniA  UNIVERSITÄT AUGSBURG", 10, True, PURPLE)
    pg = slide.shapes.add_textbox(Inches(7.0), Inches(7.05), Inches(2.7), Inches(0.35))
    p = pg.text_frame.paragraphs[0]
    p.alignment = PP_ALIGN.RIGHT
    set_run(ensure_run(p), f"{TODAY}  ·  {page}", 10, False, FOOTER)


def title_bar(slide, title):
    box = slide.shapes.add_textbox(Inches(0.55), Inches(0.35), Inches(9.1), Inches(0.65))
    set_run(ensure_run(box.text_frame.paragraphs[0]), title, 26, True, PURPLE)
    line = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0.55), Inches(1.0), Inches(9.1), Pt(2.5))
    fill_shape(line, PURPLE)
    return 1.2


def intro(slide, top, text):
    box = slide.shapes.add_textbox(Inches(0.55), Inches(top), Inches(9.1), Inches(0.7))
    tf = box.text_frame
    tf.word_wrap = True
    set_run(ensure_run(tf.paragraphs[0]), text, 15, False, INK)
    return top + 0.7


def card(slide, left, top, width, height, title, bullets, strong=False):
    shape = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, left, top, width, height)
    fill_shape(shape, PURPLE if strong else LAVENDER)
    try:
        shape.adjustments[0] = 0.1
    except Exception:
        pass
    tc = WHITE if strong else PURPLE
    bc = WHITE if strong else INK
    tb = slide.shapes.add_textbox(left + Inches(0.2), top + Inches(0.18), width - Inches(0.35), Inches(0.4))
    set_run(ensure_run(tb.text_frame.paragraphs[0]), title, 15, True, tc)
    body = slide.shapes.add_textbox(left + Inches(0.2), top + Inches(0.55), width - Inches(0.35), height - Inches(0.7))
    tf = body.text_frame
    tf.word_wrap = True
    first = True
    for item in bullets:
        p = tf.paragraphs[0] if first else tf.add_paragraph()
        first = False
        p.space_after = Pt(5)
        set_run(ensure_run(p), "•  " + item, 12, False, bc)


def title_slide(prs, title, subtitle, meta):
    slide = blank(prs)
    bg = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, 0, 0, prs.slide_width, prs.slide_height)
    fill_shape(bg, PURPLE)
    panel = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, 0, 0, Inches(4.4), prs.slide_height)
    fill_shape(panel, WHITE)

    logo = slide.shapes.add_textbox(Inches(0.45), Inches(0.45), Inches(3.6), Inches(0.7))
    set_run(ensure_run(logo.text_frame.paragraphs[0]), "uniA", 26, True, PURPLE)
    p = logo.text_frame.add_paragraph()
    set_run(ensure_run(p), "UNIVERSITÄT AUGSBURG", 9, True, PURPLE)

    block = slide.shapes.add_textbox(Inches(0.45), Inches(4.7), Inches(3.6), Inches(2.2))
    tf = block.text_frame
    tf.word_wrap = True
    set_run(ensure_run(tf.paragraphs[0]), title, 28, True, PURPLE)
    p = tf.add_paragraph()
    p.space_before = Pt(8)
    set_run(ensure_run(p), subtitle, 16, False, PURPLE)
    p = tf.add_paragraph()
    p.space_before = Pt(16)
    set_run(ensure_run(p), meta, 12, False, MUTED)


def table_slide(prs, title, intro_text, headers, rows, page, note=None):
    slide = blank(prs)
    top = title_bar(slide, title)
    if intro_text:
        top = intro(slide, top, intro_text)
    table_shape = slide.shapes.add_table(
        len(rows) + 1, len(headers), Inches(0.45), Inches(top), Inches(9.2), Inches(0.42 * (len(rows) + 1))
    )
    table = table_shape.table
    for c, h in enumerate(headers):
        cell = table.cell(0, c)
        cell.text = h
        cell.fill.solid()
        cell.fill.fore_color.rgb = LAVENDER
        for p in cell.text_frame.paragraphs:
            for r in p.runs:
                r.font.bold = True
                r.font.size = Pt(11)
                r.font.color.rgb = PURPLE
                r.font.name = "Calibri"
    for ri, row in enumerate(rows, 1):
        for c, val in enumerate(row):
            cell = table.cell(ri, c)
            cell.text = val
            for p in cell.text_frame.paragraphs:
                for run in p.runs:
                    run.font.size = Pt(11)
                    run.font.name = "Calibri"
                    run.font.color.rgb = PURPLE if c == 0 else INK
                    run.font.bold = c == 0
    if note:
        nb = slide.shapes.add_textbox(Inches(0.55), Inches(6.35), Inches(9.1), Inches(0.55))
        tf = nb.text_frame
        tf.word_wrap = True
        set_run(ensure_run(tf.paragraphs[0]), note, 13, False, INK)
    footer(slide, page)


def build():
    prs = Presentation()
    prs.slide_width = Inches(10)
    prs.slide_height = Inches(7.5)

    title_slide(
        prs,
        "Digitale Türschilder",
        "Betriebsmodelle & Pilotentscheidung",
        f"{AUDIENCE}\nChristian Mögele",
    )

    # 2 Ausgangslage
    slide = blank(prs)
    top = title_bar(slide, "Ausgangslage & Ziel der Sitzung")
    top = intro(
        slide,
        top,
        "Digitale Türschilder waren originärer Bestandteil des Bauprojekts LGB. "
        "Software und Schnittstellen sind weitgehend ausgearbeitet; offen sind vor allem Zuständigkeiten und Betriebsmodell.",
    )
    card(
        slide,
        Inches(0.55),
        Inches(top),
        Inches(4.4),
        Inches(3.8),
        "Bereits vorhanden",
        [
            "Raumbezogene Stundenplan-Darstellung",
            "Anbindung Moses / Digicampus (Test)",
            "Temporärbuchung freier Slots (lokal)",
        ],
        False,
    )
    card(
        slide,
        Inches(5.15),
        Inches(top),
        Inches(4.4),
        Inches(3.8),
        "Heute klären",
        [
            "Leitstelle für die Endgeräte",
            "Gerätepfad (iPad vs. Android)",
            "Freigabe Pilot mit 2–3 Testgeräten",
        ],
        True,
    )
    footer(slide, 2)

    # 3 Hardware
    slide = blank(prs)
    top = title_bar(slide, "Hardware: iPad vs. Android")
    top = intro(
        slide,
        top,
        "Für Dauerbetrieb am Türschild entscheidend: Akku/Brandschutz und zuverlässige PoE-Versorgung.",
    )
    card(
        slide,
        Inches(0.55),
        Inches(top),
        Inches(4.4),
        Inches(4.0),
        "iPad — kritische Punkte",
        [
            "Eingebauter Akku — potenzielles Brandschutzthema bei Wandmontage / Dauerbetrieb",
            "Keine zuverlässigen PoE-Lade-/Netzadapter",
            "Höhere Stückkosten (ca. 2–3×); MDM denkbar, Zuständigkeit offen",
        ],
        False,
    )
    card(
        slide,
        Inches(5.15),
        Inches(top),
        Inches(4.4),
        Inches(4.0),
        "Android — Vorteile",
        [
            "Geräte ohne Akku verfügbar",
            "Nativer PoE-Support — Strom und Netz über ein Kabel",
            "Günstiger; Wartung über bestehenden Rahmenvertrag denkbar",
        ],
        True,
    )
    footer(slide, 3)

    # 4 Schichten
    table_slide(
        prs,
        "Betriebsschichten",
        "Zuständigkeit muss je Schicht klar sein — insbesondere bei den Endgeräten.",
        ["Schicht", "Inhalt", "Typische Zuständigkeit"],
        [
            ["Fach / Inhalt", "Raumbelegung, Buchungsregeln, Pilot-Feedback", "Medizinische Fakultät"],
            ["Anwendung & Schnittstelle", "Display-Software, Backend, Server (Pilot)", "Med. Fakultät (Übergabe später)"],
            ["Netzwerk", "Zugang, VLAN, Firewall, PoE / Verkabelung", "RZ"],
            ["Endgerät", "Gerät, Updates, Montage, Ersatz", "RZ oder Abtlg. V — eine Leitstelle"],
        ],
        4,
    )

    # 5 Modelle
    table_slide(
        prs,
        "Mögliche Betriebsmodelle",
        None,
        ["", "A · RZ / iPad", "B · Abtlg. V / Android", "C · Hybrid"],
        [
            ["Endgerät", "RZ (MDM)", "Abtlg. V (+ Wartungsvertrag)", "eine Leitstelle festlegen"],
            ["Netz", "RZ", "RZ (Koordination nötig)", "RZ verbindlich"],
            ["Akku / PoE", "kritisch", "ohne Akku / natives PoE", "je nach Gerät"],
            ["Kosten Pilot", "höher (~900 €)", "niedriger", "je nach Gerät"],
            ["Voraussetzung", "RZ übernimmt Endgeräte", "Abtlg. V übernimmt Endgeräte", "klare Leitstelle + RZ-Netz"],
        ],
        5,
        note="Empfehlung für den Pilot: Modell C — Netz beim RZ, eine Leitstelle für Endgeräte, bevorzugt Android ohne Akku mit nativem PoE.",
    )

    # 6 Beschluss
    slide = blank(prs)
    top = title_bar(slide, "Pilot & Beschlussvorschlag")
    top = intro(slide, top, "Investition jetzt nur für 2–3 Testgeräte — kein Voll-Rollout.")
    box = slide.shapes.add_textbox(Inches(0.55), Inches(top), Inches(9.1), Inches(4.5))
    tf = box.text_frame
    tf.word_wrap = True
    items = [
        "Leitstelle Endgeräte festlegen: RZ oder Abtlg. V.",
        "Netzwerk & Zugang obliegen dem RZ; Anbindung der Pilotgeräte wird unterstützt.",
        "Pilot: 2–3 Geräte (bevorzugt Android ohne Akku / natives PoE) zur internen Erprobung.",
        "Nach Auswertung: Entscheidung zu Produktivbetrieb, SLA und ggf. Rollout.",
    ]
    first = True
    for i, item in enumerate(items, 1):
        p = tf.paragraphs[0] if first else tf.add_paragraph()
        first = False
        p.space_after = Pt(12)
        set_run(ensure_run(p), f"{i}.  {item}", 16, False, INK)
    footer(slide, 6)

    # 7 Ende
    title_slide(
        prs,
        "Fragen & Abstimmung",
        "Leitstelle Endgeräte — und welcher Gerätepfad für den Pilot?",
        AUDIENCE,
    )

    prs.save(OUT)
    print(f"Wrote {OUT} ({len(prs.slides)} slides)")


if __name__ == "__main__":
    build()
