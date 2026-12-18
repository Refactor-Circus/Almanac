import { AtriumIntegrationError as e, atriumStatus as t, useAtriumIntegration as n } from "@refactor-circus/atrium";
import { ref as r } from "vue";
// src/components/almanac.ts
var i = [
	"draft",
	"published",
	"withdrawn"
], a = [
	"hybrid",
	"lexical",
	"semantic",
	"linear"
], o = [
	"none",
	"neighbors",
	"section"
];
function s() {
	return n("almanac").client;
}
function c(e, t) {
	let n = `/almanac/documents/${encodeURIComponent(e)}`;
	return t ? `${n}?collection=${encodeURIComponent(t)}` : n;
}
function l(e) {
	return e.start === e.end ? `p. ${e.start}` : `pp. ${e.start}–${e.end}`;
}
function u(e) {
	return e.join(" › ");
}
function d(e) {
	switch (e) {
		case "published":
		case "live":
		case "indexed":
		case "match": return "success";
		case "building":
		case "parsing":
		case "parsed":
		case "chunked":
		case "pending": return "info";
		case "draft":
		case "retired":
		case "superseded": return "neutral";
		case "withdrawn":
		case "missing-unpublished":
		case "extra":
		case "chunk-count-differs": return "warning";
		case "failed":
		case "unparseable":
		case "missing":
		case "content-differs": return "error";
		default: return "neutral";
	}
}
function f(e) {
	return typeof e == "number" ? Number.isInteger(e) ? String(e) : e.toFixed(3) : "—";
}
function p(e) {
	return typeof e == "number" ? e.toFixed(1) : "—";
}
function m(e) {
	let t = e.metrics.overall;
	return typeof t == "object" && t ? t : {};
}
function h(t) {
	if (!t.response.ok) throw new e(t.response.status, t.error);
	return t.data;
}
function g(e) {
	return e;
}
function _(t) {
	let n = t instanceof e ? t.body : null;
	return typeof n?.message == "string" ? n.message : t instanceof Error ? t.message : String(t);
}
function v() {
	let n = r(null), i = r(!1), a = r(!1);
	function o() {
		n.value = null, i.value = !1;
	}
	async function s(r) {
		a.value = !0, o();
		try {
			return await r(), !0;
		} catch (r) {
			let a = r instanceof e ? r.body : null;
			return t(r) === 403 ? i.value = !0 : n.value = Object.values(a?.errors ?? {})[0]?.[0] ?? _(r), !1;
		} finally {
			a.value = !1;
		}
	}
	return {
		message: n,
		forbidden: i,
		busy: a,
		run: s,
		reset: o
	};
}
export { c as a, p as c, u as d, d as f, h as i, m as l, v as m, o as n, g as o, s as p, a as r, f as s, i as t, l as u };
