import { d as e, i as t, m as n, p as r, u as i } from "./almanac-SQP2XJpl.js";
import { t as a } from "./AlmanacNotices-BBha8Ujf.js";
import { t as o } from "./AlmanacStatusBadge-BSyB5x5X.js";
import { UBadge as s, UButton as c, UCard as l, UCheckbox as u, UDashboardNavbar as d, UDashboardPanel as f, UEmpty as p, UForm as m, UFormField as h, UPagination as g, USkeleton as _, UTable as v } from "@refactor-circus/atrium/ui";
import { AtriumDetails as y, AtriumIntegrationScreen as b, AtriumNoAccess as x, AtriumPageHeader as S, AtriumSelect as C, AtriumState as w, atriumStatus as T, useHead as E } from "@refactor-circus/atrium";
import { Fragment as D, computed as O, createBlock as k, createCommentVNode as A, createElementBlock as j, createElementVNode as M, createTextVNode as N, createVNode as P, defineComponent as F, openBlock as I, reactive as L, ref as R, renderList as z, shallowRef as B, toDisplayString as V, unref as H, withCtx as U } from "vue";
import { useI18n as W } from "vue-i18n";
import { useRoute as G } from "vue-router";
// src/components/AlmanacChunks.vue?vue&type=script&setup=true&lang.ts
var K = { class: "flex flex-wrap items-end justify-between gap-3" }, q = { class: "font-medium" }, J = {
	key: 4,
	class: "flex flex-col gap-4"
}, Y = {
	class: "text-sm text-muted",
	"data-testid": "almanac-chunk-count"
}, ee = { class: "flex flex-col gap-3" }, te = { class: "flex flex-wrap items-center gap-2 text-xs text-muted" }, X = { class: "font-mono" }, Z = {
	key: 0,
	"data-testid": "almanac-chunk-section"
}, ne = { "data-testid": "almanac-chunk-pages" }, re = { class: "whitespace-pre-line text-sm" }, ie = { class: "font-mono text-xs text-muted" }, Q = /* @__PURE__ */ F({
	__name: "AlmanacChunks",
	props: {
		documentId: {},
		versions: {}
	},
	setup(n) {
		let a = n, { t: o } = W(), u = r(), d = R(""), f = R(1), m = B([]), v = R(0), y = R(!1), b = R(!1), S = R(!1), E = O(() => a.versions.map((e) => ({
			value: e.version,
			label: e.version
		})));
		async function N() {
			if (!u) y.value = !0;
			else try {
				let e = { per_page: 50 };
				d.value !== "" && (e.version = d.value), f.value > 1 && (e.page = f.value);
				let n = t(await u.GET("/documents/{document}/chunks", { params: {
					path: { document: a.documentId },
					query: e
				} }));
				m.value = n.data, v.value = n.meta.total, b.value = !1, S.value = !1;
			} catch (e) {
				let t = T(e);
				S.value = t === 403, b.value = t !== 403, m.value = [];
			} finally {
				y.value = !0;
			}
		}
		async function F(e) {
			d.value = typeof e == "string" ? e : "", f.value = 1, await N();
		}
		async function L(e) {
			f.value = e, await N();
		}
		return N(), (t, n) => {
			let r = C, a = h, u = x, T = _, O = c, R = w, B = p, W = s, G = g, Q = l;
			return I(), k(Q, { "data-testid": "almanac-chunks" }, {
				header: U(() => [M("div", K, [M("h2", q, V(H(o)("almanac.chunks.title")), 1), P(a, {
					label: H(o)("almanac.chunks.version"),
					name: "version",
					class: "min-w-48"
				}, {
					default: U(() => [P(r, {
						"model-value": H(d),
						items: H(E),
						blank: H(o)("almanac.chunks.current_version"),
						class: "w-full",
						"data-testid": "almanac-chunk-version",
						"onUpdate:modelValue": F
					}, null, 8, [
						"model-value",
						"items",
						"blank"
					])]),
					_: 1
				}, 8, ["label"])])]),
				default: U(() => [H(S) ? (I(), k(u, {
					key: 0,
					compact: ""
				})) : H(y) ? H(b) ? (I(), k(R, {
					key: 2,
					kind: "error",
					compact: "",
					title: H(o)("almanac.chunks.load_failed"),
					"data-testid": "almanac-chunks-error"
				}, {
					default: U(() => [P(O, {
						size: "sm",
						variant: "outline",
						icon: "i-lucide-refresh-cw",
						label: H(o)("almanac.retry"),
						onClick: n[0] ||= (e) => N()
					}, null, 8, ["label"])]),
					_: 1
				}, 8, ["title"])) : H(m).length === 0 ? (I(), k(B, {
					key: 3,
					icon: "i-lucide-blocks",
					title: H(o)("almanac.chunks.none"),
					variant: "naked",
					size: "sm",
					"data-testid": "almanac-no-chunks"
				}, null, 8, ["title"])) : (I(), j("div", J, [
					M("p", Y, V(H(o)("almanac.chunks.count", H(v))), 1),
					M("ol", ee, [(I(!0), j(D, null, z(H(m), (t) => (I(), j("li", {
						key: t.chunk,
						class: "flex flex-col gap-1 rounded-md border border-default p-3",
						"data-testid": "almanac-chunk"
					}, [
						M("div", te, [
							M("span", X, "#" + V(t.ordinal), 1),
							P(W, {
								color: "neutral",
								variant: "outline",
								size: "sm",
								label: t.kind
							}, null, 8, ["label"]),
							t.section.length > 0 ? (I(), j("span", Z, V(H(e)(t.section)), 1)) : A("", !0),
							M("span", ne, V(H(i)(t.pages)), 1),
							M("span", null, V(H(o)("almanac.chunks.tokens", t.token_count)), 1)
						]),
						M("p", re, V(t.text), 1),
						M("p", ie, V(t.chunk), 1)
					]))), 128))]),
					H(v) > H(50) ? (I(), k(G, {
						key: 0,
						page: H(f),
						total: H(v),
						"items-per-page": H(50),
						class: "self-end",
						"data-testid": "almanac-chunk-pagination",
						"onUpdate:page": L
					}, null, 8, [
						"page",
						"total",
						"items-per-page"
					])) : A("", !0)
				])) : (I(), k(T, {
					key: 1,
					class: "h-24"
				}))]),
				_: 1
			});
		};
	}
}), ae = { class: "font-medium" }, oe = { class: "text-sm text-muted" }, se = /* @__PURE__ */ F({
	__name: "AlmanacIngest",
	props: { documentId: {} },
	emits: ["ingested"],
	setup(e, { emit: i }) {
		let o = e, s = i, { t: d } = W(), f = r(), p = n(), h = L({
			reparse: !1,
			rechunk: !1
		}), g = R(null);
		async function _() {
			g.value = null;
			let e = null;
			if (f && await p.run(async () => {
				e = t(await f.POST("/documents/{document}/ingest", {
					params: { path: { document: o.documentId } },
					body: {
						reparse: h.reparse,
						rechunk: h.rechunk
					}
				}));
			}) && e !== null) {
				let t = e;
				g.value = d(`almanac.ingest.outcome.${t.outcome}`, {
					written: t.written,
					unchanged: t.unchanged,
					removed: t.removed
				}), s("ingested", t);
			}
		}
		return (e, t) => {
			let n = u, r = c, i = m, o = l;
			return I(), k(o, { "data-testid": "almanac-ingest" }, {
				header: U(() => [M("h2", ae, V(H(d)("almanac.ingest.title")), 1)]),
				default: U(() => [P(i, {
					state: H(h),
					class: "flex flex-col gap-3",
					"data-testid": "almanac-ingest-form",
					onSubmit: _
				}, {
					default: U(() => [
						M("p", oe, V(H(d)("almanac.ingest.description")), 1),
						P(n, {
							modelValue: H(h).reparse,
							"onUpdate:modelValue": t[0] ||= (e) => H(h).reparse = e,
							label: H(d)("almanac.ingest.reparse"),
							description: H(d)("almanac.ingest.reparse_hint"),
							"data-testid": "almanac-ingest-reparse"
						}, null, 8, [
							"modelValue",
							"label",
							"description"
						]),
						P(n, {
							modelValue: H(h).rechunk,
							"onUpdate:modelValue": t[1] ||= (e) => H(h).rechunk = e,
							label: H(d)("almanac.ingest.rechunk"),
							description: H(d)("almanac.ingest.rechunk_hint"),
							"data-testid": "almanac-ingest-rechunk"
						}, null, 8, [
							"modelValue",
							"label",
							"description"
						]),
						P(r, {
							type: "submit",
							icon: "i-lucide-refresh-cw",
							class: "self-start",
							label: H(d)("almanac.ingest.submit"),
							loading: H(p).busy.value,
							"data-testid": "almanac-ingest-submit"
						}, null, 8, ["label", "loading"]),
						P(a, {
							notice: H(g),
							message: H(p).message.value,
							forbidden: H(p).forbidden.value
						}, null, 8, [
							"notice",
							"message",
							"forbidden"
						])
					]),
					_: 1
				}, 8, ["state"])]),
				_: 1
			});
		};
	}
}), ce = {
	class: "flex flex-col gap-5",
	"data-testid": "almanac-document"
}, le = {
	class: "truncate",
	"data-testid": "almanac-document-title"
}, ue = { class: "font-medium" }, de = { class: "font-mono text-xs" }, fe = { class: "flex flex-col gap-1" }, pe = {
	key: 0,
	class: "text-xs text-error",
	"data-testid": "almanac-version-failure"
}, $ = { class: "tabular-nums" }, me = { class: "tabular-nums" }, he = { class: "text-xs text-muted" }, ge = /* @__PURE__ */ F({
	__name: "AlmanacDocument",
	props: {
		documentId: {},
		collection: {}
	},
	setup(e) {
		let n = e, { t: i, locale: a } = W(), s = r(), u = B(null), d = B([]), f = R(!1), m = R(!1), h = R(!1), g = R(!1), b = O(() => u.value === null ? [] : [u.value]), C = O(() => new Intl.DateTimeFormat(a.value, {
			dateStyle: "medium",
			timeStyle: "short"
		})), E = O(() => [
			{
				id: "version",
				header: i("almanac.document.version")
			},
			{
				id: "status",
				header: i("almanac.document.version_status")
			},
			{
				id: "pages",
				header: i("almanac.document.page_count")
			},
			{
				id: "chunks",
				header: i("almanac.document.chunks_written")
			},
			{
				id: "pipeline",
				header: i("almanac.document.pipeline")
			},
			{
				id: "indexed",
				header: i("almanac.document.indexed_at")
			}
		]);
		function F(e) {
			return e ? C.value.format(new Date(e)) : "—";
		}
		async function L() {
			return !s || !n.collection ? n.documentId : t(await s.GET("/documents", { params: { query: {
				collection: n.collection,
				query: n.documentId,
				per_page: 100
			} } })).data.find((e) => e.document === n.documentId && e.collection === n.collection)?.id ?? null;
		}
		async function G(e) {
			s && (d.value = t(await s.GET("/documents/{document}/versions", { params: { path: { document: e } } })).data);
		}
		async function K() {
			if (!s) f.value = !0;
			else try {
				let e = await L();
				if (e === null) {
					h.value = !0;
					return;
				}
				u.value = t(await s.GET("/documents/{document}", { params: { path: { document: e } } })).data, await G(u.value.id), m.value = !1, h.value = !1;
			} catch (e) {
				let t = T(e);
				g.value = t === 403, h.value = t === 404, m.value = t !== 403 && t !== 404;
			} finally {
				f.value = !0;
			}
		}
		async function q() {
			u.value && await G(u.value.id).catch(() => void 0);
		}
		function J(e) {
			return Object.entries(e).map(([e, t]) => `${e}: ${Array.isArray(t) ? t.join(", ") : String(t)}`).join(" · ") || "—";
		}
		function Y(e) {
			return [
				{
					key: "slug",
					label: i("almanac.document.slug"),
					value: e.document,
					mono: !0
				},
				{
					key: "collection",
					label: i("almanac.document.collection"),
					value: e.collection
				},
				{
					key: "status",
					label: i("almanac.document.status")
				},
				{
					key: "visibility",
					label: i("almanac.document.visibility"),
					value: i(`almanac.visibility.${e.visibility}`)
				},
				{
					key: "language",
					label: i("almanac.document.language"),
					value: e.language
				},
				{
					key: "source",
					label: i("almanac.document.source"),
					value: i(`almanac.source_type.${e.source_type}`)
				},
				{
					key: "mime_type",
					label: i("almanac.document.mime_type"),
					value: e.mime_type ?? "—"
				},
				{
					key: "file",
					label: i("almanac.document.file"),
					value: e.file_url ?? "—",
					href: e.file_url ?? void 0
				},
				{
					key: "version",
					label: i("almanac.document.current_version"),
					value: e.version ?? "—",
					mono: !0
				},
				{
					key: "chunk_count",
					label: i("almanac.document.chunk_count"),
					value: e.chunk_count ?? "—"
				},
				{
					key: "owners",
					label: i("almanac.document.owners"),
					value: J(e.owners)
				},
				{
					key: "terms",
					label: i("almanac.document.terms"),
					value: J(e.terms)
				},
				{
					key: "effective",
					label: i("almanac.document.effective_at"),
					value: F(e.effective_at)
				},
				{
					key: "expires",
					label: i("almanac.document.expires_at"),
					value: F(e.expires_at)
				},
				{
					key: "external",
					label: i("almanac.document.external"),
					value: [e.external_source, e.external_id].filter(Boolean).join(" · ") || "—"
				},
				{
					key: "updated",
					label: i("almanac.document.updated_at"),
					value: F(e.updated_at)
				},
				{
					key: "id",
					label: i("almanac.document.id"),
					value: e.id,
					mono: !0
				}
			];
		}
		return K(), (e, t) => {
			let n = x, r = _, a = c, s = w, C = S, T = y, O = l, L = p, R = v;
			return I(), j("div", ce, [H(g) ? (I(), k(n, { key: 0 })) : H(f) ? H(h) ? (I(), k(s, {
				key: 2,
				icon: "i-lucide-search-x",
				title: H(i)("almanac.document.not_found"),
				"data-testid": "almanac-not-found"
			}, {
				default: U(() => [P(a, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-arrow-left",
					to: "/almanac/library",
					label: H(i)("almanac.library.title")
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : H(m) || H(u) === null ? (I(), k(s, {
				key: 3,
				kind: "error",
				title: H(i)("almanac.document.load_failed"),
				"data-testid": "almanac-load-error"
			}, {
				default: U(() => [P(a, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-refresh-cw",
					label: H(i)("almanac.retry"),
					"data-testid": "almanac-retry",
					onClick: t[0] ||= (e) => K()
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : (I(!0), j(D, { key: 4 }, z(H(b), (e) => (I(), j(D, { key: e.id }, [
				P(C, {
					title: e.title,
					description: e.description ?? null
				}, {
					title: U(() => [M("span", le, V(e.title), 1)]),
					_: 2
				}, 1032, ["title", "description"]),
				P(O, null, {
					default: U(() => [P(T, {
						items: Y(e),
						"data-testid": "almanac-details"
					}, {
						status: U(() => [P(o, { status: e.status }, null, 8, ["status"])]),
						_: 2
					}, 1032, ["items"])]),
					_: 2
				}, 1024),
				P(se, {
					"document-id": e.id,
					onIngested: q
				}, null, 8, ["document-id"]),
				P(O, { "data-testid": "almanac-versions" }, {
					header: U(() => [M("h2", ue, V(H(i)("almanac.document.versions")), 1)]),
					default: U(() => [P(R, {
						data: H(d),
						columns: H(E),
						caption: H(i)("almanac.document.versions"),
						"data-testid": "almanac-versions-table"
					}, {
						empty: U(() => [P(L, {
							icon: "i-lucide-file-clock",
							title: H(i)("almanac.document.no_versions"),
							variant: "naked",
							size: "sm",
							"data-testid": "almanac-no-versions"
						}, null, 8, ["title"])]),
						"version-cell": U(({ row: e }) => [M("span", de, V(e.original.version), 1)]),
						"status-cell": U(({ row: e }) => [M("span", fe, [P(o, { status: e.original.status }, null, 8, ["status"]), e.original.failure ? (I(), j("span", pe, V(e.original.failure), 1)) : A("", !0)])]),
						"pages-cell": U(({ row: e }) => [M("span", $, V(e.original.page_count ?? "—"), 1)]),
						"chunks-cell": U(({ row: e }) => [M("span", me, V(H(i)("almanac.document.chunks_of", {
							written: e.original.chunks_written,
							count: e.original.chunk_count
						})), 1)]),
						"pipeline-cell": U(({ row: e }) => [M("span", he, V([e.original.parser, e.original.chunker].filter(Boolean).join(" · ") || "—"), 1)]),
						"indexed-cell": U(({ row: e }) => [N(V(F(e.original.indexed_at)), 1)]),
						_: 1
					}, 8, [
						"data",
						"columns",
						"caption"
					])]),
					_: 1
				}),
				P(Q, {
					"document-id": e.id,
					versions: H(d)
				}, null, 8, ["document-id", "versions"])
			], 64))), 128)) : (I(), k(r, {
				key: 1,
				class: "h-48"
			}))]);
		};
	}
}), _e = /* @__PURE__ */ F({
	__name: "[document]",
	setup(e) {
		let { t } = W(), n = G(), r = O(() => String(n.params.document ?? "")), i = O(() => typeof n.query.collection == "string" ? n.query.collection : null);
		return E({ title: () => t("almanac.document.heading") }), (e, n) => {
			let a = c, o = d, s = b, l = f;
			return I(), k(l, null, {
				header: U(() => [P(o, { title: H(t)("almanac.document.heading") }, {
					leading: U(() => [P(a, {
						to: "/almanac/library",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-arrow-left",
						"aria-label": H(t)("almanac.library.title")
					}, null, 8, ["aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: U(() => [P(s, {
					"screen-key": "almanac.document",
					record: H(r)
				}, {
					default: U(() => [(I(), k(ge, {
						key: `${H(i) ?? ""}:${H(r)}`,
						"document-id": H(r),
						collection: H(i)
					}, null, 8, ["document-id", "collection"]))]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { _e as default };
