import fs from "node:fs/promises";
import path from "node:path";
import { Presentation, PresentationFile } from "@oai/artifact-tool";

const workspace = "C:/Users/hebir/OneDrive/Documents/MONEYMAGNET/website/bazi-03";
const output = path.join(workspace, "output", "BaZi_Vedic_Swiss_Grid_Report_Final.pptx");
const logoPath = "C:/Users/hebir/OneDrive/Documents/MONEYMAGNET/djnorhawk/ANOTHER LOGO.png";
const baziImagePath = path.join(workspace, "tmp", "natal-chong-desktop.png");
const vedic1Path = path.join(workspace, ".codex-build", "ppt-bazi-template", "assets", "vedic-houses-01-06.png");
const vedic2Path = path.join(workspace, ".codex-build", "ppt-bazi-template", "assets", "vedic-houses-07-12.png");

const W = 1280;
const H = 720;
const M = 64;
const G = 18;
const COL = (W - 2 * M - 11 * G) / 12;
const FONT = "Arial";
const FONT_NARROW = "Arial Narrow";
const C = {
  black: "#111111",
  paper: "#F7F7F5",
  red: "#E32219",
  gray: "#555555",
  light: "#D8D8D4",
  white: "#FFFFFF",
};

const deck = Presentation.create({ slideSize: { width: W, height: H } });
deck.theme.defaultFont = FONT;

const [logoBytes, baziBytes, vedic1Bytes, vedic2Bytes] = await Promise.all([
  fs.readFile(logoPath),
  fs.readFile(baziImagePath),
  fs.readFile(vedic1Path),
  fs.readFile(vedic2Path),
]);

function x(col) {
  return M + col * (COL + G);
}

function span(cols) {
  return cols * COL + (cols - 1) * G;
}

function text(slide, value, position, style = {}, name) {
  const shape = slide.shapes.add({
    geometry: "textbox",
    name,
    position,
    fill: "none",
    line: { style: "solid", fill: "none", width: 0 },
  });
  shape.text = value;
  shape.text.style = {
    typeface: FONT,
    fontSize: 20,
    color: C.black,
    insets: 0,
    ...style,
  };
  return shape;
}

function block(slide, position, fill, line = fill) {
  return slide.shapes.add({
    geometry: "rect",
    position,
    fill,
    line: { style: "solid", fill: line, width: 0 },
  });
}

function rule(slide, left, top, width, color = C.black, height = 1) {
  return block(slide, { left, top, width, height }, color);
}

function base(slide) {
  slide.background.fill = C.paper;
}

function header(slide, index, title, section = "BAZI × VEDIC") {
  base(slide);
  text(slide, index, { left: M, top: 32, width: 70, height: 50 }, {
    typeface: FONT_NARROW,
    fontSize: 36,
    bold: true,
    color: C.red,
  });
  text(slide, title, { left: x(2), top: 34, width: span(8), height: 48 }, {
    typeface: FONT_NARROW,
    fontSize: 37,
    bold: true,
    color: C.black,
  });
  text(slide, section, { left: x(10), top: 45, width: span(2), height: 22 }, {
    fontSize: 10,
    bold: true,
    color: C.gray,
    alignment: "right",
  });
  rule(slide, M, 98, W - 2 * M, C.black, 2);
  text(slide, index, { left: W - M - 34, top: H - 35, width: 34, height: 18 }, {
    fontSize: 9,
    bold: true,
    color: C.gray,
    alignment: "right",
  });
}

function label(slide, value, position) {
  return text(slide, value.toUpperCase(), position, {
    fontSize: 10,
    bold: true,
    color: C.gray,
  });
}

function styleTable(table, { fontSize = 15, headerFill = C.black, firstColumn = false } = {}) {
  const fontSizePx = fontSize * 4 / 3;
  table.borders.assign({ style: "solid", fill: C.light, width: 1 });
  table.cells.block({ row: 0, column: 0, rowCount: table.rows.length, columnCount: table.columns.length }).assign({
    margins: { left: 8, right: 8, top: 5, bottom: 5 },
    anchor: "middle",
    horizontalOverflow: "clip",
  });
  for (let row = 0; row < table.rows.length; row += 1) {
    for (let column = 0; column < table.columns.length; column += 1) {
      const cell = table.getCell(row, column);
      const isHeader = row === 0;
      const isFirstColumn = firstColumn && column === 0 && row > 0;
      cell.fill = isHeader ? headerFill : (isFirstColumn ? C.paper : C.white);
      cell.text.style = {
        typeface: FONT,
        fontSize: fontSizePx,
        bold: isHeader || isFirstColumn,
        color: isHeader ? C.white : C.black,
      };
    }
  }
}

function field(slide, title, value, left, top, width) {
  label(slide, title, { left, top, width, height: 18 });
  text(slide, value, { left, top: top + 24, width, height: 42 }, {
    typeface: FONT_NARROW,
    fontSize: 24,
    bold: true,
  });
  rule(slide, left, top + 70, width, C.light, 1);
}

// 01 — Cover
{
  const slide = deck.slides.add();
  base(slide);
  block(slide, { left: 0, top: 0, width: 28, height: H }, C.red);
  rule(slide, M, 80, span(8), C.black, 2);
  text(slide, "BAZI ×\nVEDIC", { left: M, top: 118, width: span(7), height: 190 }, {
    typeface: FONT_NARROW,
    fontSize: 70,
    bold: true,
    color: C.black,
  });
  text(slide, "CONSULTATION REPORT", { left: M, top: 326, width: span(6), height: 34 }, {
    fontSize: 16,
    bold: true,
    color: C.red,
  });
  label(slide, "Client", { left: M, top: 454, width: span(2), height: 18 });
  text(slide, "[CLIENT NAME]", { left: M, top: 478, width: span(6), height: 48 }, {
    typeface: FONT_NARROW,
    fontSize: 34,
    bold: true,
  });
  label(slide, "Date of birth", { left: M, top: 556, width: span(2), height: 18 });
  text(slide, "[DD MMMM YYYY]", { left: M, top: 580, width: span(4), height: 34 }, {
    fontSize: 18,
  });
  slide.images.add({
    blob: logoBytes,
    contentType: "image/png",
    alt: "DJ Nordhawk seal logo",
    fit: "contain",
    crop: { left: 0.55, top: 0, right: 0, bottom: 0 },
    position: { left: x(9), top: 74, width: span(3), height: 120 },
  });
  text(slide, "PRIVATE / CONFIDENTIAL", { left: x(9), top: 590, width: span(3), height: 20 }, {
    fontSize: 10,
    bold: true,
    color: C.gray,
    alignment: "right",
  });
  slide.speakerNotes.text = "Design reference: https://designmd.app/library/swiss-grid-conference";
}

// 02 — Executive Summary
{
  const slide = deck.slides.add();
  header(slide, "01", "EXECUTIVE SUMMARY");
  label(slide, "Summary", { left: x(2), top: 142, width: span(2), height: 18 });
  for (let i = 0; i < 7; i += 1) rule(slide, x(2), 200 + i * 58, span(9), C.light, 1);
  block(slide, { left: M, top: 126, width: COL, height: 470 }, C.red);
  text(slide, "01", { left: M + 10, top: 142, width: COL - 20, height: 90 }, {
    typeface: FONT_NARROW,
    fontSize: 56,
    bold: true,
    color: C.white,
    alignment: "center",
  });
}

// 03 — BaZi chart
{
  const slide = deck.slides.add();
  header(slide, "02", "BAZI CHART", "FOUR PILLARS");
  slide.images.add({
    blob: baziBytes,
    contentType: "image/png",
    alt: "BaZi chart screenshot from the calculation engine",
    fit: "cover",
    crop: { left: 0.04, top: 0.17, right: 0.04, bottom: 0.09 },
    position: { left: M, top: 132, width: span(8), height: 500 },
  });
  field(slide, "Day Master", "[FROM ENGINE]", x(9), 148, span(3));
  field(slide, "Yong Shen", "[MANUAL]", x(9), 276, span(3));
  field(slide, "Ji Shen", "[MANUAL]", x(9), 404, span(3));
  label(slide, "Source", { left: x(9), top: 560, width: span(3), height: 18 });
  text(slide, "HTML chart render", { left: x(9), top: 584, width: span(3), height: 26 }, {
    fontSize: 15,
    color: C.gray,
  });
}

// 04 — Interaction map
{
  const slide = deck.slides.add();
  header(slide, "03", "INTERACTION MAP", "BAZI");
  text(slide, "DAY\nMASTER", { left: M, top: 146, width: span(3), height: 90 }, {
    typeface: FONT_NARROW,
    fontSize: 42,
    bold: true,
  });
  text(slide, "[STEM / ELEMENT]", { left: M, top: 258, width: span(3), height: 48 }, {
    typeface: FONT_NARROW,
    fontSize: 28,
    bold: true,
    color: C.red,
  });
  field(slide, "Yong Shen", "[MANUAL]", M, 386, span(3));
  field(slide, "Ji Shen", "[MANUAL]", M, 506, span(3));
  const interactions = slide.tables.add({
    rows: 5,
    columns: 4,
    left: x(4),
    top: 146,
    width: span(8),
    height: 444,
    columnWidths: [145, 225, 225, span(8) - 595],
    values: [
      ["Type", "Pillars / Elements", "Relation", "Notes"],
      ["Clash", "[FROM ENGINE]", "[VALUE]", ""],
      ["Harm", "[FROM ENGINE]", "[VALUE]", ""],
      ["Punishment", "[FROM ENGINE]", "[VALUE]", ""],
      ["Harmony", "[FROM ENGINE]", "[VALUE]", ""],
    ],
  });
  styleTable(interactions, { fontSize: 16 });
}

// 05 — Luck pillars
{
  const slide = deck.slides.add();
  header(slide, "04", "LUCK PILLARS", "NEXT FOUR CYCLES");
  label(slide, "Consultant notes", { left: M, top: 132, width: span(3), height: 18 });
  rule(slide, M, 182, span(12), C.light, 1);
  rule(slide, M, 232, span(12), C.light, 1);
  const table = slide.tables.add({
    rows: 5,
    columns: 6,
    left: M,
    top: 280,
    width: span(12),
    height: 340,
    columnWidths: [90, 190, 190, 210, 220, span(12) - 900],
    values: [
      ["No.", "Age Range", "Calendar Years", "Luck Pillar", "Element Focus", "Notes"],
      ["01", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]", ""],
      ["02", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]", ""],
      ["03", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]", ""],
      ["04", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]", ""],
    ],
  });
  styleTable(table, { fontSize: 16 });
}

function annualSlide(index, title, rangeLabel, startNo) {
  const slide = deck.slides.add();
  header(slide, index, title, rangeLabel);
  label(slide, "Consultant notes", { left: M, top: 130, width: span(3), height: 18 });
  rule(slide, M, 176, span(12), C.light, 1);
  const rows = [["No.", "Year", "Annual Pillar", "Stem Relation", "Branch Interaction", "Theme / Notes"]];
  for (let i = 0; i < 5; i += 1) rows.push([String(startNo + i).padStart(2, "0"), "[YEAR]", "[VALUE]", "[VALUE]", "[VALUE]", ""]);
  const table = slide.tables.add({
    rows: 6,
    columns: 6,
    left: M,
    top: 228,
    width: span(12),
    height: 396,
    columnWidths: [80, 140, 210, 235, 250, span(12) - 915],
    values: rows,
  });
  styleTable(table, { fontSize: 16 });
}

annualSlide("05", "ANNUAL PILLARS", "YEARS 01–05", 1);
annualSlide("06", "ANNUAL PILLARS", "YEARS 06–10", 6);

// 08 — Vedic chart, houses 1–6
{
  const slide = deck.slides.add();
  header(slide, "07", "VEDIC CHART", "KHANA 01–06");
  slide.images.add({
    blob: vedic1Bytes,
    contentType: "image/png",
    alt: "Vedic chart houses one to six captured from generated HTML",
    fit: "contain",
    position: { left: M, top: 128, width: span(12), height: 512 },
  });
}

// 09 — Vedic chart, houses 7–12
{
  const slide = deck.slides.add();
  header(slide, "08", "VEDIC CHART", "KHANA 07–12");
  slide.images.add({
    blob: vedic2Bytes,
    contentType: "image/png",
    alt: "Vedic chart houses seven to twelve captured from generated HTML",
    fit: "contain",
    position: { left: M, top: 128, width: span(12), height: 512 },
  });
}

function planetSlide(index, section, planets) {
  const slide = deck.slides.add();
  header(slide, index, "PLANETARY POSITIONS", section);
  const rows = [["Planet", "Sign", "House", "Degree", "Nakshatra", "Pada", "AK / DK / etc.", "Status"]];
  planets.forEach(p => rows.push([p, "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]"]));
  const table = slide.tables.add({
    rows: rows.length,
    columns: 8,
    left: M,
    top: 146,
    width: span(12),
    height: 448,
    columnWidths: [120, 135, 95, 120, 180, 80, 190, span(12) - 920],
    values: rows,
  });
  styleTable(table, { fontSize: 16, firstColumn: true });
}

planetSlide("09", "LUMINARIES & INNER PLANETS", ["Sun", "Moon", "Mars", "Mercury", "Jupiter"]);
planetSlide("10", "OUTER PLANETS & NODES", ["Venus", "Saturn", "Rahu", "Ketu"]);

// 11 — Remedy
{
  const slide = deck.slides.add();
  header(slide, "11", "REMEDY", "PRIORITY PLAN");
  const table = slide.tables.add({
    rows: 4,
    columns: 5,
    left: M,
    top: 146,
    width: span(12),
    height: 462,
    columnWidths: [90, 210, 280, 360, span(12) - 940],
    values: [
      ["Priority", "Target", "Objective", "Recommended Action", "Cadence / Notes"],
      ["01", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]"],
      ["02", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]"],
      ["03", "[VALUE]", "[VALUE]", "[VALUE]", "[VALUE]"],
    ],
  });
  styleTable(table, { fontSize: 16 });
  table.cells.block({ row: 1, column: 0, rowCount: 3, columnCount: 1 }).assign({
    fill: C.red,
    textStyle: { typeface: FONT_NARROW, fontSize: 26, bold: true, color: C.white },
    anchor: "middle",
  });
}

// 12 — Career direction
{
  const slide = deck.slides.add();
  header(slide, "12", "CAREER DIRECTION", "ALIGNED WITH YONG SHEN");
  field(slide, "Yong Shen", "[MANUAL]", M, 132, span(3));
  text(slide, "[PRIMARY CAREER PRINCIPLE]", { left: x(4), top: 150, width: span(8), height: 48 }, {
    typeface: FONT_NARROW,
    fontSize: 28,
    bold: true,
  });
  const table = slide.tables.add({
    rows: 7,
    columns: 5,
    left: M,
    top: 246,
    width: span(12),
    height: 378,
    columnWidths: [90, 240, 330, 270, span(12) - 930],
    values: [
      ["No.", "Element / Function", "Career Fields", "Suitable Roles", "Notes"],
      ["01", "[VALUE]", "[VALUE]", "[VALUE]", ""],
      ["02", "[VALUE]", "[VALUE]", "[VALUE]", ""],
      ["03", "[VALUE]", "[VALUE]", "[VALUE]", ""],
      ["04", "[VALUE]", "[VALUE]", "[VALUE]", ""],
      ["05", "[VALUE]", "[VALUE]", "[VALUE]", ""],
      ["06", "[VALUE]", "[VALUE]", "[VALUE]", ""],
    ],
  });
  styleTable(table, { fontSize: 15 });
}

await fs.mkdir(path.dirname(output), { recursive: true });
const pptx = await PresentationFile.exportPptx(deck);
await pptx.save(output);
console.log(output);

