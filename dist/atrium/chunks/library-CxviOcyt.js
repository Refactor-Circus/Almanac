import { t as e } from "./AlmanacStatusBadge-BSyB5x5X.js";
import { a as t, i as n, p as r, t as i } from "./almanac-SQP2XJpl.js";
import { UBadge as a, UButton as ee, UCard as te, UDashboardNavbar as o, UDashboardPanel as s, UEmpty as ne, UForm as c, UFormField as re, UInput as ie, ULink as ae, UPagination as oe, USkeleton as se, UTable as ce } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as l, AtriumNoAccess as le, AtriumSelect as ue, AtriumState as de, atriumStatus as u, useHead as d } from "@refactor-circus/atrium";
import { Fragment as f, computed as p, createBlock as m, createCommentVNode as h, createElementBlock as g, createElementVNode as _, createTextVNode as v, createVNode as y, defineComponent as b, openBlock as x, reactive as S, ref as C, renderList as fe, shallowRef as w, toDisplayString as T, unref as E, withCtx as D } from "vue";
import { useI18n as O } from "vue-i18n";
import { useRoute as k, useRouter as A } from "vue-router";
// src/components/AlmanacLibrary.vue?vue&type=script&setup=true&lang.ts
var pe = {
	class: "flex flex-col gap-4",
	"data-testid": "almanac-library"
}, j = ["aria-label"], M = { class: "flex flex-col gap-2" }, N = { class: "flex items-center justify-between gap-2" }, P = { class: "truncate font-medium" }, F = { class: "text-sm text-muted" }, I = { class: "mt-field-label flex gap-2" }, L = { class: "flex flex-col" }, R = { class: "font-mono text-xs text-muted" }, z = { class: "flex flex-wrap items-center gap-1" }, B = { class: "font-mono text-xs" }, me = { class: "tabular-nums" }, V = /* @__PURE__ */ b({
	__name: "AlmanacLibrary",
	setup(o) {
		let { t: s, locale: l } = O(), d = k(), b = A(), V = r();
		function H(e) {
			let t = d.query[e];
			return typeof t == "string" ? t : "";
		}
		let U = S({
			collection: H("collection"),
			status: H("status"),
			query: H("query")
		}), W = C({ ...U }), G = C(1), K = w([]), q = w([]), J = C(0), Y = C(!1), X = C(!1), Z = C(!1), he = p(() => new Intl.DateTimeFormat(l.value, { dateStyle: "medium" })), ge = p(() => K.value.map((e) => ({
			value: e.collection,
			label: e.label
		}))), _e = p(() => i.map((e) => ({
			value: e,
			label: s(`almanac.status.${e}`)
		}))), ve = p(() => [
			{
				id: "title",
				header: s("almanac.library.document")
			},
			{
				id: "collection",
				header: s("almanac.library.collection")
			},
			{
				id: "status",
				header: s("almanac.library.status")
			},
			{
				id: "version",
				header: s("almanac.library.version")
			},
			{
				id: "chunks",
				header: s("almanac.library.chunks")
			},
			{
				id: "updated",
				header: s("almanac.library.updated")
			}
		]);
		function ye(e) {
			return K.value.find((t) => t.collection === e)?.label ?? e;
		}
		function be() {
			let e = { per_page: 25 };
			return W.value.collection !== "" && (e.collection = W.value.collection), i.includes(W.value.status) && (e.status = W.value.status), W.value.query.trim() !== "" && (e.query = W.value.query.trim()), G.value > 1 && (e.page = G.value), e;
		}
		async function xe() {
			if (V) try {
				K.value = n(await V.GET("/collections")).data;
			} catch {
				K.value = [];
			}
		}
		async function Q() {
			if (!V) Y.value = !0;
			else try {
				let e = n(await V.GET("/documents", { params: { query: be() } }));
				q.value = e.data, J.value = e.meta.total, X.value = !1, Z.value = !1;
			} catch (e) {
				let t = u(e);
				Z.value = t === 403, X.value = t !== 403, q.value = [];
			} finally {
				Y.value = !0;
			}
		}
		async function $() {
			W.value = { ...U }, G.value = 1;
			let e = [
				"collection",
				"status",
				"query"
			], t = Object.fromEntries(Object.entries(d.query).filter(([t]) => !e.includes(t))), n = Object.fromEntries(e.filter((e) => W.value[e] !== "").map((e) => [e, W.value[e]]));
			await b.replace({ query: {
				...t,
				...n
			} }), await Q();
		}
		async function Se(e) {
			U.collection = e, await $();
		}
		async function Ce() {
			Object.assign(U, {
				collection: "",
				status: "",
				query: ""
			}), await $();
		}
		async function we(e) {
			G.value = e, await Q();
		}
		return xe(), Q(), (n, r) => {
			let i = le, o = a, l = ee, u = te, d = ie, p = re, b = ue, S = c, C = se, w = de, O = ne, k = ae, A = ce, V = oe;
			return x(), g("div", pe, [E(Z) ? (x(), m(i, { key: 0 })) : (x(), g(f, { key: 1 }, [
				E(K).length > 0 ? (x(), g("section", {
					key: 0,
					"aria-label": E(s)("almanac.library.collections"),
					class: "grid gap-3 sm:grid-cols-2 lg:grid-cols-3",
					"data-testid": "almanac-collections"
				}, [(x(!0), g(f, null, fe(E(K), (e) => (x(), m(u, {
					key: e.collection,
					"data-testid": "almanac-collection"
				}, {
					default: D(() => [_("div", M, [
						_("div", N, [_("h2", P, T(e.label), 1), e.default ? (x(), m(o, {
							key: 0,
							color: "primary",
							variant: "subtle",
							label: E(s)("almanac.library.default")
						}, null, 8, ["label"])) : h("", !0)]),
						_("p", F, T(E(s)(`almanac.collection_kind.${e.kind}`)) + " · " + T(e.languages.join(", ")), 1),
						y(l, {
							size: "sm",
							variant: "outline",
							icon: "i-lucide-filter",
							class: "self-start",
							label: E(s)("almanac.library.show_documents"),
							"aria-label": E(s)("almanac.library.show_documents_of", { collection: e.label }),
							"data-testid": "almanac-show-collection",
							onClick: (t) => Se(e.collection)
						}, null, 8, [
							"label",
							"aria-label",
							"onClick"
						])
					])]),
					_: 2
				}, 1024))), 128))], 8, j)) : h("", !0),
				y(S, {
					state: E(U),
					role: "search",
					"aria-label": E(s)("almanac.library.filter_label"),
					class: "grid items-start gap-3 sm:grid-cols-4",
					"data-testid": "almanac-filters",
					onSubmit: $
				}, {
					default: D(() => [
						y(p, {
							label: E(s)("almanac.library.search"),
							name: "query"
						}, {
							default: D(() => [y(d, {
								modelValue: E(U).query,
								"onUpdate:modelValue": r[0] ||= (e) => E(U).query = e,
								type: "search",
								class: "w-full",
								"data-testid": "almanac-filter-query"
							}, null, 8, ["modelValue"])]),
							_: 1
						}, 8, ["label"]),
						y(p, {
							label: E(s)("almanac.library.collection"),
							name: "collection"
						}, {
							default: D(() => [y(b, {
								modelValue: E(U).collection,
								"onUpdate:modelValue": r[1] ||= (e) => E(U).collection = e,
								items: E(ge),
								blank: E(s)("almanac.library.all_collections"),
								class: "w-full",
								"data-testid": "almanac-filter-collection"
							}, null, 8, [
								"modelValue",
								"items",
								"blank"
							])]),
							_: 1
						}, 8, ["label"]),
						y(p, {
							label: E(s)("almanac.library.status"),
							name: "status"
						}, {
							default: D(() => [y(b, {
								modelValue: E(U).status,
								"onUpdate:modelValue": r[2] ||= (e) => E(U).status = e,
								items: E(_e),
								blank: E(s)("almanac.library.all_statuses"),
								class: "w-full",
								"data-testid": "almanac-filter-status"
							}, null, 8, [
								"modelValue",
								"items",
								"blank"
							])]),
							_: 1
						}, 8, ["label"]),
						_("div", I, [y(l, {
							type: "submit",
							variant: "outline",
							icon: "i-lucide-search",
							label: E(s)("almanac.library.filter"),
							"data-testid": "almanac-filter"
						}, null, 8, ["label"]), y(l, {
							color: "neutral",
							variant: "ghost",
							icon: "i-lucide-x",
							label: E(s)("almanac.library.reset"),
							"data-testid": "almanac-reset",
							onClick: Ce
						}, null, 8, ["label"])])
					]),
					_: 1
				}, 8, ["state", "aria-label"]),
				E(Y) ? E(X) ? (x(), m(w, {
					key: 2,
					kind: "error",
					title: E(s)("almanac.library.load_failed"),
					"data-testid": "almanac-load-error"
				}, {
					default: D(() => [y(l, {
						size: "sm",
						variant: "outline",
						icon: "i-lucide-refresh-cw",
						label: E(s)("almanac.retry"),
						"data-testid": "almanac-retry",
						onClick: r[3] ||= (e) => Q()
					}, null, 8, ["label"])]),
					_: 1
				}, 8, ["title"])) : (x(), g(f, { key: 3 }, [y(A, {
					data: E(q),
					columns: E(ve),
					caption: E(s)("almanac.library.documents"),
					class: "rounded-md border border-default",
					"data-testid": "almanac-documents-table"
				}, {
					empty: D(() => [y(O, {
						icon: "i-lucide-library",
						title: E(s)("almanac.library.none"),
						variant: "naked",
						"data-testid": "almanac-no-documents"
					}, null, 8, ["title"])]),
					"title-cell": D(({ row: e }) => [_("span", L, [y(k, {
						to: E(t)(e.original.id),
						class: "font-medium underline-offset-2 hover:underline",
						"data-testid": "almanac-document-link"
					}, {
						default: D(() => [v(T(e.original.title), 1)]),
						_: 2
					}, 1032, ["to"]), _("span", R, T(e.original.document), 1)])]),
					"collection-cell": D(({ row: e }) => [v(T(ye(e.original.collection)), 1)]),
					"status-cell": D(({ row: t }) => [y(e, { status: t.original.status }, null, 8, ["status"])]),
					"version-cell": D(({ row: t }) => [_("span", z, [_("span", B, T(t.original.version ?? "—"), 1), t.original.version_status ? (x(), m(e, {
						key: 0,
						status: t.original.version_status
					}, null, 8, ["status"])) : h("", !0)])]),
					"chunks-cell": D(({ row: e }) => [_("span", me, T(e.original.chunk_count ?? "—"), 1)]),
					"updated-cell": D(({ row: e }) => [v(T(E(he).format(new Date(e.original.updated_at))), 1)]),
					_: 1
				}, 8, [
					"data",
					"columns",
					"caption"
				]), E(J) > E(25) ? (x(), m(V, {
					key: 0,
					page: E(G),
					total: E(J),
					"items-per-page": E(25),
					class: "self-end",
					"data-testid": "almanac-pagination",
					"onUpdate:page": we
				}, null, 8, [
					"page",
					"total",
					"items-per-page"
				])) : h("", !0)], 64)) : (x(), m(C, {
					key: 1,
					class: "h-32"
				}))
			], 64))]);
		};
	}
}), H = /* @__PURE__ */ b({
	__name: "library",
	setup(e) {
		let { t } = O();
		return d({ title: () => t("almanac.library.title") }), (e, n) => {
			let r = o, i = l, a = s;
			return x(), m(a, null, {
				header: D(() => [y(r, { title: E(t)("almanac.library.title") }, null, 8, ["title"])]),
				body: D(() => [y(i, { "screen-key": "almanac.library" }, {
					default: D(() => [y(V)]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { H as default };
