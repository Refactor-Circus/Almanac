import { t as e } from "./AlmanacNotices-BBha8Ujf.js";
import { a as t, d as ee, i as n, m as r, n as i, o as a, p as o, r as s, u as c } from "./almanac-SQP2XJpl.js";
import { UAlert as l, UButton as u, UCard as d, UCheckbox as f, UCheckboxGroup as te, UDashboardNavbar as p, UDashboardPanel as m, UEmpty as h, UForm as g, UFormField as ne, UInput as re, ULink as _, URadioGroup as v } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as y, AtriumSelect as ie, atriumStatus as b, useHead as x } from "@refactor-circus/atrium";
import { Fragment as S, computed as C, createBlock as w, createCommentVNode as T, createElementBlock as E, createElementVNode as D, createTextVNode as O, createVNode as k, defineComponent as A, openBlock as j, reactive as M, ref as N, renderList as P, shallowRef as F, toDisplayString as I, unref as L, withCtx as R } from "vue";
import { useI18n as z } from "vue-i18n";
// src/components/AlmanacPassage.vue?vue&type=script&setup=true&lang.ts
var B = {
	class: "flex flex-col gap-1",
	"data-testid": "almanac-passage"
}, V = { class: "flex flex-wrap items-baseline gap-2 text-sm font-medium" }, H = {
	key: 0,
	class: "font-mono",
	"data-testid": "almanac-passage-number"
}, U = {
	key: 2,
	"data-testid": "almanac-citation"
}, W = { class: "flex flex-wrap gap-2 text-xs text-muted" }, G = {
	key: 0,
	"data-testid": "almanac-passage-section"
}, K = { "data-testid": "almanac-passage-pages" }, q = {
	class: "whitespace-pre-line text-sm",
	"data-testid": "almanac-passage-text"
}, J = /* @__PURE__ */ A({
	__name: "AlmanacPassage",
	props: { passage: {} },
	setup(e) {
		let { t } = z();
		return (n, r) => {
			let i = _;
			return j(), E("article", B, [
				D("p", V, [e.passage.n === void 0 ? T("", !0) : (j(), E("span", H, "[" + I(e.passage.n) + "]", 1)), e.passage.citation.url ? (j(), w(i, {
					key: 1,
					to: e.passage.citation.url,
					target: "_blank",
					class: "underline-offset-2 hover:underline",
					"data-testid": "almanac-citation"
				}, {
					default: R(() => [O(I(e.passage.citation.label), 1)]),
					_: 1
				}, 8, ["to"])) : (j(), E("span", U, I(e.passage.citation.label), 1))]),
				D("p", W, [e.passage.section.length > 0 ? (j(), E("span", G, I(L(ee)(e.passage.section)), 1)) : T("", !0), D("span", K, I(L(c)(e.passage.pages)), 1)]),
				D("p", q, [O(I(e.passage.text), 1), e.passage.truncated ? (j(), E(S, { key: 0 }, [O(I(L(t)("almanac.search.passage_truncated")), 1)], 64)) : T("", !0)])
			]);
		};
	}
}), ae = {
	class: "flex flex-col gap-5",
	"data-testid": "almanac-search"
}, oe = { class: "grid items-start gap-3 sm:grid-cols-3" }, se = {
	key: 0,
	class: "grid gap-4 sm:grid-cols-2",
	"data-testid": "almanac-search-filters"
}, ce = {
	role: "status",
	"aria-live": "polite",
	class: "flex flex-col gap-2 empty:hidden",
	"data-testid": "almanac-results-status"
}, le = {
	key: 0,
	class: "text-sm font-medium",
	"data-testid": "almanac-results-summary"
}, ue = ["aria-label"], de = { class: "flex flex-wrap items-baseline justify-between gap-2" }, fe = { class: "text-xs text-muted" }, pe = { class: "flex flex-col gap-3" }, me = ["aria-label"], he = {
	key: 1,
	class: "flex flex-col gap-3"
}, ge = {
	key: 2,
	class: "text-sm text-muted",
	"data-testid": "almanac-passages-truncated"
}, _e = { class: "font-medium" }, ve = { class: "flex list-decimal flex-col gap-1 pl-5 text-sm" }, ye = { key: 1 }, Y = /* @__PURE__ */ A({
	__name: "AlmanacSearch",
	setup(ee) {
		let { t: c } = z(), p = o(), m = r(), y = M({
			kind: "documents",
			query: "",
			collection: "",
			mode: "",
			rerank: !1,
			expand: "none"
		}), x = F([]), A = F({}), B = N({}), V = F(null), H = F(null), U = C(() => [{
			value: "documents",
			label: c("almanac.search.kind_documents")
		}, {
			value: "passages",
			label: c("almanac.search.kind_passages")
		}]), W = C(() => x.value.map((e) => ({
			value: e.collection,
			label: e.label
		}))), G = C(() => s.map((e) => ({
			value: e,
			label: c(`almanac.mode.${e}`)
		}))), K = C(() => i.map((e) => ({
			value: e,
			label: c(`almanac.expand.${e}`)
		}))), q = C(() => x.value.find((e) => y.collection === "" ? e.default : e.collection === y.collection) ?? null), Y = C(() => (q.value?.filters ?? []).map((e) => ({
			filter: e,
			items: (A.value[e.key] ?? []).map((e) => ({
				value: e.value,
				label: c("almanac.search.facet_value", {
					value: e.value,
					count: e.documents
				})
			}))
		})).filter((e) => e.items.length > 0)), X = C(() => V.value ? c("almanac.search.found_documents", {
			count: V.value.results.length,
			mode: Z(V.value.mode)
		}, V.value.results.length) : H.value ? c("almanac.search.found_passages", {
			count: H.value.passages.length,
			mode: Z(H.value.mode)
		}, H.value.passages.length) : ""), be = C(() => V.value?.reranked ?? H.value?.reranked ?? !1), xe = C(() => V.value?.rerank_failed ?? H.value?.rerank_failed ?? !1);
		function Z(e) {
			return e !== null && s.includes(e) ? c(`almanac.mode.${e}`) : c("almanac.search.default_mode");
		}
		async function Se() {
			if (p) {
				try {
					x.value = n(await p.GET("/collections")).data;
				} catch (e) {
					m.forbidden.value = b(e) === 403;
				}
				await Q();
			}
		}
		async function Q() {
			if (B.value = {}, A.value = {}, p && q.value !== null) try {
				A.value = n(await p.GET("/collections/{collection}/filters", { params: { path: { collection: q.value.collection } } })).facets;
			} catch {
				A.value = {};
			}
		}
		async function Ce(e) {
			y.collection = typeof e == "string" ? e : "", await Q();
		}
		function $(e) {
			return Object.fromEntries((q.value?.filters ?? []).filter((t) => t.mode === e && (B.value[t.key]?.length ?? 0) > 0).map((e) => [e.parameter, B.value[e.key]]));
		}
		function we(e, t) {
			B.value = {
				...B.value,
				[e]: Array.isArray(t) ? t.filter((e) => typeof e == "string") : []
			};
		}
		async function Te() {
			if (!p) return;
			let e = {
				query: y.query.trim(),
				rerank: y.rerank,
				filters: a($("filter")),
				boosts: a($("boost")),
				...y.collection === "" ? {} : { collection: y.collection },
				...s.includes(y.mode) ? { mode: y.mode } : {}
			};
			V.value = null, H.value = null, await m.run(async () => {
				if (y.kind === "passages") H.value = n(await p.POST("/retrieve", { body: {
					...e,
					expand: y.expand
				} }));
				else {
					let t = n(await p.POST("/search", { body: {
						...e,
						query: e.query === "" ? null : e.query
					} }));
					V.value = t, A.value = {
						...A.value,
						...t.facets
					};
				}
			});
		}
		return Se(), (ee, n) => {
			let r = v, i = re, a = ne, o = ie, s = f, p = te, b = u, x = g, C = d, A = l, M = h, N = _;
			return j(), E("div", ae, [
				k(C, null, {
					default: R(() => [k(x, {
						state: L(y),
						role: "search",
						"aria-label": L(c)("almanac.search.form_label"),
						class: "flex flex-col gap-4",
						"data-testid": "almanac-search-form",
						onSubmit: Te
					}, {
						default: R(() => [
							k(r, {
								modelValue: L(y).kind,
								"onUpdate:modelValue": n[0] ||= (e) => L(y).kind = e,
								legend: L(c)("almanac.search.kind"),
								items: L(U),
								orientation: "horizontal",
								"data-testid": "almanac-search-kind"
							}, null, 8, [
								"modelValue",
								"legend",
								"items"
							]),
							k(a, {
								label: L(c)("almanac.search.query"),
								name: "query"
							}, {
								default: R(() => [k(i, {
									modelValue: L(y).query,
									"onUpdate:modelValue": n[1] ||= (e) => L(y).query = e,
									type: "search",
									class: "w-full",
									"data-testid": "almanac-search-query"
								}, null, 8, ["modelValue"])]),
								_: 1
							}, 8, ["label"]),
							D("div", oe, [
								k(a, {
									label: L(c)("almanac.search.collection"),
									name: "collection"
								}, {
									default: R(() => [k(o, {
										"model-value": L(y).collection,
										items: L(W),
										blank: L(c)("almanac.search.default_collection"),
										class: "w-full",
										"data-testid": "almanac-search-collection",
										"onUpdate:modelValue": Ce
									}, null, 8, [
										"model-value",
										"items",
										"blank"
									])]),
									_: 1
								}, 8, ["label"]),
								k(a, {
									label: L(c)("almanac.search.mode"),
									name: "mode"
								}, {
									default: R(() => [k(o, {
										modelValue: L(y).mode,
										"onUpdate:modelValue": n[2] ||= (e) => L(y).mode = e,
										items: L(G),
										blank: L(c)("almanac.search.default_mode"),
										class: "w-full",
										"data-testid": "almanac-search-mode"
									}, null, 8, [
										"modelValue",
										"items",
										"blank"
									])]),
									_: 1
								}, 8, ["label"]),
								L(y).kind === "passages" ? (j(), w(a, {
									key: 0,
									label: L(c)("almanac.search.expand"),
									name: "expand"
								}, {
									default: R(() => [k(o, {
										modelValue: L(y).expand,
										"onUpdate:modelValue": n[3] ||= (e) => L(y).expand = e,
										items: L(K),
										class: "w-full",
										"data-testid": "almanac-search-expand"
									}, null, 8, ["modelValue", "items"])]),
									_: 1
								}, 8, ["label"])) : T("", !0)
							]),
							k(s, {
								modelValue: L(y).rerank,
								"onUpdate:modelValue": n[4] ||= (e) => L(y).rerank = e,
								label: L(c)("almanac.search.rerank"),
								description: L(c)("almanac.search.rerank_hint"),
								"data-testid": "almanac-search-rerank"
							}, null, 8, [
								"modelValue",
								"label",
								"description"
							]),
							L(Y).length > 0 ? (j(), E("div", se, [(j(!0), E(S, null, P(L(Y), (e) => (j(), w(p, {
								key: e.filter.key,
								"model-value": L(B)[e.filter.key] ?? [],
								legend: e.filter.mode === "boost" ? L(c)("almanac.search.boost_legend", { label: e.filter.label }) : e.filter.label,
								items: e.items,
								"data-testid": `almanac-search-filter-${e.filter.key}`,
								"onUpdate:modelValue": (t) => we(e.filter.key, t)
							}, null, 8, [
								"model-value",
								"legend",
								"items",
								"data-testid",
								"onUpdate:modelValue"
							]))), 128))])) : T("", !0),
							k(b, {
								type: "submit",
								icon: "i-lucide-search",
								class: "self-start",
								label: L(y).kind === "passages" ? L(c)("almanac.search.retrieve") : L(c)("almanac.search.submit"),
								loading: L(m).busy.value,
								"data-testid": "almanac-search-submit"
							}, null, 8, ["label", "loading"])
						]),
						_: 1
					}, 8, ["state", "aria-label"])]),
					_: 1
				}),
				D("div", ce, [L(X) ? (j(), E("p", le, [O(I(L(X)), 1), L(be) ? (j(), E(S, { key: 0 }, [O(" · " + I(L(c)("almanac.search.reranked")), 1)], 64)) : T("", !0)])) : T("", !0), L(xe) ? (j(), w(A, {
					key: 1,
					color: "warning",
					variant: "subtle",
					icon: "i-lucide-triangle-alert",
					title: L(c)("almanac.search.rerank_failed"),
					"data-testid": "almanac-rerank-failed"
				}, null, 8, ["title"])) : T("", !0)]),
				k(e, {
					message: L(m).message.value,
					forbidden: L(m).forbidden.value
				}, null, 8, ["message", "forbidden"]),
				L(V) ? (j(), E("section", {
					key: 0,
					"aria-label": L(c)("almanac.search.results"),
					class: "flex flex-col gap-3",
					"data-testid": "almanac-results"
				}, [L(V).results.length === 0 ? (j(), w(M, {
					key: 0,
					icon: "i-lucide-search-x",
					title: L(c)("almanac.search.no_results"),
					variant: "naked",
					"data-testid": "almanac-no-results"
				}, null, 8, ["title"])) : T("", !0), (j(!0), E(S, null, P(L(V).results, (e) => (j(), w(C, {
					key: `${e.collection}:${e.document}`,
					"data-testid": "almanac-result"
				}, {
					header: R(() => [D("div", de, [k(N, {
						to: L(t)(e.document, e.collection),
						class: "font-medium underline-offset-2 hover:underline",
						"data-testid": "almanac-result-link"
					}, {
						default: R(() => [O(I(e.title), 1)]),
						_: 2
					}, 1032, ["to"]), D("span", fe, I(e.collection) + " · " + I(L(c)("almanac.search.score", { score: e.score.toFixed(3) })), 1)])]),
					default: R(() => [D("ol", pe, [(j(!0), E(S, null, P(e.passages, (e) => (j(), E("li", { key: e.chunk }, [k(J, { passage: e }, null, 8, ["passage"])]))), 128))])]),
					_: 2
				}, 1024))), 128))], 8, ue)) : T("", !0),
				L(H) ? (j(), E("section", {
					key: 1,
					"aria-label": L(c)("almanac.search.passages"),
					class: "flex flex-col gap-3",
					"data-testid": "almanac-passages"
				}, [
					L(H).passages.length === 0 ? (j(), w(M, {
						key: 0,
						icon: "i-lucide-search-x",
						title: L(c)("almanac.search.no_passages"),
						variant: "naked",
						"data-testid": "almanac-no-passages"
					}, null, 8, ["title"])) : (j(), E("ol", he, [(j(!0), E(S, null, P(L(H).passages, (e) => (j(), E("li", { key: e.chunk }, [k(C, null, {
						default: R(() => [k(J, { passage: e }, null, 8, ["passage"])]),
						_: 2
					}, 1024)]))), 128))])),
					L(H).truncated ? (j(), E("p", ge, I(L(c)("almanac.search.truncated")), 1)) : T("", !0),
					L(H).sources.length > 0 ? (j(), w(C, {
						key: 3,
						"data-testid": "almanac-sources"
					}, {
						header: R(() => [D("h2", _e, I(L(c)("almanac.search.sources")), 1)]),
						default: R(() => [D("ol", ve, [(j(!0), E(S, null, P(L(H).sources, (e) => (j(), E("li", {
							key: e.document,
							"data-testid": "almanac-source"
						}, [e.url ? (j(), w(N, {
							key: 0,
							to: e.url,
							target: "_blank",
							class: "underline-offset-2 hover:underline"
						}, {
							default: R(() => [O(I(e.title), 1)]),
							_: 2
						}, 1032, ["to"])) : (j(), E("span", ye, I(e.title), 1))]))), 128))])]),
						_: 1
					})) : T("", !0)
				], 8, me)) : T("", !0)
			]);
		};
	}
}), X = /* @__PURE__ */ A({
	__name: "search",
	setup(e) {
		let { t } = z();
		return x({ title: () => t("almanac.search.title") }), (e, ee) => {
			let n = p, r = y, i = m;
			return j(), w(i, null, {
				header: R(() => [k(n, { title: L(t)("almanac.search.title") }, null, 8, ["title"])]),
				body: R(() => [k(r, { "screen-key": "almanac.search" }, {
					default: R(() => [k(Y)]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { X as default };
