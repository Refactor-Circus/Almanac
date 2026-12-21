import { t as e } from "./AlmanacNotices-BBha8Ujf.js";
import { t } from "./AlmanacStatusBadge-BSyB5x5X.js";
import { i as n, m as r, p as i } from "./almanac-SQP2XJpl.js";
import { UButton as a, UCard as ee, UCheckbox as te, UDashboardNavbar as o, UDashboardPanel as s, UEmpty as ne, UForm as re, UFormField as ie, USkeleton as ae, UTable as c } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as l, AtriumNoAccess as oe, AtriumSelect as se, AtriumState as ce, atriumStatus as u, useHead as d } from "@refactor-circus/atrium";
import { Fragment as f, computed as p, createBlock as m, createCommentVNode as h, createElementBlock as g, createElementVNode as _, createTextVNode as v, createVNode as y, defineComponent as b, isRef as le, openBlock as x, reactive as S, ref as C, renderList as w, shallowRef as T, toDisplayString as E, unref as D, withCtx as O } from "vue";
import { useI18n as k } from "vue-i18n";
// src/components/AlmanacGenerations.vue?vue&type=script&setup=true&lang.ts
var ue = {
	class: "flex flex-col gap-5",
	"data-testid": "almanac-generations"
}, de = { class: "flex flex-col" }, fe = { class: "font-mono text-xs font-medium" }, pe = { class: "text-xs text-muted" }, me = {
	key: 0,
	class: "text-xs text-muted"
}, he = { class: "font-mono text-xs" }, A = { class: "font-medium" }, j = { class: "text-sm text-muted" }, M = { class: "flex gap-2" }, N = { class: "font-medium" }, P = { class: "text-sm text-muted" }, F = { class: "grid items-start gap-3 sm:grid-cols-2" }, I = { class: "mt-4 flex flex-col gap-3" }, L = {
	role: "status",
	"aria-live": "polite",
	class: "empty:hidden",
	"data-testid": "almanac-compare-status"
}, R = {
	key: 0,
	class: "flex flex-col gap-2",
	"data-testid": "almanac-comparison"
}, ge = { class: "text-sm font-medium" }, _e = { class: "flex flex-wrap gap-2" }, ve = { class: "tabular-nums" }, ye = {
	key: 0,
	class: "text-sm text-muted"
}, be = ["aria-label"], xe = { class: "font-mono text-xs" }, Se = { class: "text-xs text-muted" }, z = /* @__PURE__ */ b({
	__name: "AlmanacGenerations",
	setup(o) {
		let { t: s, locale: l } = k(), d = i(), b = r(), z = r(), B = T([]), V = C(!1), H = C(!1), U = C(!1), W = T(null), G = C(!1), K = C(null), q = S({
			from: "",
			to: "",
			coverage_only: !1
		}), J = T(null), Y = p(() => new Intl.DateTimeFormat(l.value, {
			dateStyle: "medium",
			timeStyle: "short"
		})), X = p(() => B.value.map((e) => ({
			value: e.name,
			label: `${e.name} (${s(`almanac.status.${e.status}`)})`
		}))), Ce = p(() => [
			{
				id: "name",
				header: s("almanac.generations.name")
			},
			{
				id: "status",
				header: s("almanac.generations.status")
			},
			{
				id: "pipeline",
				header: s("almanac.generations.pipeline")
			},
			{
				id: "pointed",
				header: s("almanac.generations.pointed_at")
			},
			{
				id: "created",
				header: s("almanac.generations.created_at")
			},
			{
				id: "actions",
				header: s("almanac.generations.actions")
			}
		]), Z = p(() => (J.value?.documents ?? []).filter((e) => e.status !== "match"));
		function Q(e) {
			return e ? Y.value.format(new Date(e)) : "—";
		}
		async function $() {
			if (!d) V.value = !0;
			else try {
				B.value = n(await d.GET("/generations")).data, H.value = !1, U.value = !1;
			} catch (e) {
				let t = u(e);
				U.value = t === 403, H.value = t !== 403;
			} finally {
				V.value = !0;
			}
		}
		function we(e) {
			W.value = e, G.value = !1, K.value = null, b.reset();
		}
		function Te() {
			W.value = null;
		}
		async function Ee() {
			let e = W.value;
			d && e !== null && (K.value = null, await b.run(async () => n(await d.POST("/generations/{generation}/point", {
				params: { path: { generation: e.id } },
				body: G.value ? { force: !0 } : {}
			}))) && (W.value = null, K.value = s("almanac.generations.pointed", {
				name: e.name,
				alias: e.alias
			}), await $()));
		}
		async function De() {
			d && (J.value = null, await z.run(async () => {
				J.value = n(await d.POST("/generations/compare", { body: {
					from: q.from,
					to: q.to,
					coverage_only: q.coverage_only
				} }));
			}));
		}
		return $(), (n, r) => {
			let i = oe, o = ae, l = a, u = ce, d = ne, p = c, S = te, C = re, T = ee, k = se, Y = ie;
			return x(), g("div", ue, [D(U) ? (x(), m(i, { key: 0 })) : D(V) ? D(H) ? (x(), m(u, {
				key: 2,
				kind: "error",
				title: D(s)("almanac.generations.load_failed"),
				"data-testid": "almanac-load-error"
			}, {
				default: O(() => [y(l, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-refresh-cw",
					label: D(s)("almanac.retry"),
					"data-testid": "almanac-retry",
					onClick: r[0] ||= (e) => $()
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : (x(), g(f, { key: 3 }, [
				y(e, {
					notice: D(K),
					message: D(W) ? null : D(b).message.value,
					forbidden: !D(W) && D(b).forbidden.value
				}, null, 8, [
					"notice",
					"message",
					"forbidden"
				]),
				y(p, {
					data: D(B),
					columns: D(Ce),
					caption: D(s)("almanac.generations.title"),
					class: "rounded-md border border-default",
					"data-testid": "almanac-generations-table"
				}, {
					empty: O(() => [y(d, {
						icon: "i-lucide-layers",
						title: D(s)("almanac.generations.none"),
						variant: "naked",
						"data-testid": "almanac-no-generations"
					}, null, 8, ["title"])]),
					"name-cell": O(({ row: e }) => [_("span", de, [
						_("span", fe, E(e.original.name), 1),
						_("span", pe, E(D(s)("almanac.generations.alias", { alias: e.original.alias })), 1),
						e.original.notes ? (x(), g("span", me, E(e.original.notes), 1)) : h("", !0)
					])]),
					"status-cell": O(({ row: e }) => [y(t, { status: e.original.status }, null, 8, ["status"])]),
					"pipeline-cell": O(({ row: e }) => [_("span", he, E(e.original.pipeline_hash.slice(0, 12)), 1)]),
					"pointed-cell": O(({ row: e }) => [v(E(Q(e.original.pointed_at)), 1)]),
					"created-cell": O(({ row: e }) => [v(E(Q(e.original.created_at)), 1)]),
					"actions-cell": O(({ row: e }) => [e.original.status === "building" ? (x(), m(l, {
						key: 0,
						size: "sm",
						variant: "outline",
						icon: "i-lucide-arrow-right-left",
						label: D(s)("almanac.generations.point"),
						"aria-label": D(s)("almanac.generations.point_at", { name: e.original.name }),
						"data-testid": "almanac-point",
						onClick: (t) => we(e.original)
					}, null, 8, [
						"label",
						"aria-label",
						"onClick"
					])) : h("", !0)]),
					_: 1
				}, 8, [
					"data",
					"columns",
					"caption"
				]),
				D(W) ? (x(), m(T, {
					key: 0,
					"data-testid": "almanac-point-card"
				}, {
					header: O(() => [_("h2", A, E(D(s)("almanac.generations.point_at", { name: D(W).name })), 1)]),
					default: O(() => [y(C, {
						state: { force: D(G) },
						class: "flex flex-col gap-3",
						"data-testid": "almanac-point-form",
						onSubmit: Ee
					}, {
						default: O(() => [
							_("p", j, E(D(s)("almanac.generations.point_description", { alias: D(W).alias })), 1),
							y(S, {
								modelValue: D(G),
								"onUpdate:modelValue": r[1] ||= (e) => le(G) ? G.value = e : null,
								label: D(s)("almanac.generations.force"),
								description: D(s)("almanac.generations.force_hint"),
								"data-testid": "almanac-point-force"
							}, null, 8, [
								"modelValue",
								"label",
								"description"
							]),
							_("div", M, [y(l, {
								type: "submit",
								icon: "i-lucide-check",
								label: D(s)("almanac.generations.point_confirm"),
								loading: D(b).busy.value,
								"data-testid": "almanac-point-confirm"
							}, null, 8, ["label", "loading"]), y(l, {
								color: "neutral",
								variant: "ghost",
								label: D(s)("almanac.cancel"),
								"data-testid": "almanac-point-cancel",
								onClick: Te
							}, null, 8, ["label"])]),
							y(e, {
								message: D(b).message.value,
								forbidden: D(b).forbidden.value
							}, null, 8, ["message", "forbidden"])
						]),
						_: 1
					}, 8, ["state"])]),
					_: 1
				})) : h("", !0),
				y(T, { "data-testid": "almanac-compare" }, {
					header: O(() => [_("h2", N, E(D(s)("almanac.generations.compare")), 1)]),
					default: O(() => [y(C, {
						state: D(q),
						class: "flex flex-col gap-3",
						"data-testid": "almanac-compare-form",
						onSubmit: De
					}, {
						default: O(() => [
							_("p", P, E(D(s)("almanac.generations.compare_description")), 1),
							_("div", F, [y(Y, {
								label: D(s)("almanac.generations.from"),
								name: "from",
								required: ""
							}, {
								default: O(() => [y(k, {
									modelValue: D(q).from,
									"onUpdate:modelValue": r[2] ||= (e) => D(q).from = e,
									items: D(X),
									class: "w-full",
									"data-testid": "almanac-compare-from"
								}, null, 8, ["modelValue", "items"])]),
								_: 1
							}, 8, ["label"]), y(Y, {
								label: D(s)("almanac.generations.to"),
								name: "to",
								required: ""
							}, {
								default: O(() => [y(k, {
									modelValue: D(q).to,
									"onUpdate:modelValue": r[3] ||= (e) => D(q).to = e,
									items: D(X),
									class: "w-full",
									"data-testid": "almanac-compare-to"
								}, null, 8, ["modelValue", "items"])]),
								_: 1
							}, 8, ["label"])]),
							y(S, {
								modelValue: D(q).coverage_only,
								"onUpdate:modelValue": r[4] ||= (e) => D(q).coverage_only = e,
								label: D(s)("almanac.generations.coverage_only"),
								"data-testid": "almanac-compare-coverage"
							}, null, 8, ["modelValue", "label"]),
							y(l, {
								type: "submit",
								icon: "i-lucide-git-compare",
								class: "self-start",
								label: D(s)("almanac.generations.compare_submit"),
								loading: D(z).busy.value,
								"data-testid": "almanac-compare-submit"
							}, null, 8, ["label", "loading"])
						]),
						_: 1
					}, 8, ["state"]), _("div", I, [
						_("div", L, [D(J) ? (x(), g("div", R, [
							_("p", ge, E(D(s)("almanac.generations.compared", {
								from: D(q).from,
								to: D(q).to
							})), 1),
							_("ul", _e, [(x(!0), g(f, null, w(D(J).summary, (e, n) => (x(), g("li", {
								key: n,
								class: "flex items-center gap-1 text-sm",
								"data-testid": "almanac-compare-summary"
							}, [y(t, { status: String(n) }, null, 8, ["status"]), _("span", ve, E(e), 1)]))), 128))]),
							D(J).truncated ? (x(), g("p", ye, E(D(s)("almanac.generations.compare_truncated")), 1)) : h("", !0)
						])) : h("", !0)]),
						y(e, {
							message: D(z).message.value,
							forbidden: D(z).forbidden.value
						}, null, 8, ["message", "forbidden"]),
						D(Z).length > 0 ? (x(), g("ul", {
							key: 0,
							class: "flex flex-col gap-1",
							"aria-label": D(s)("almanac.generations.differing"),
							"data-testid": "almanac-compare-documents"
						}, [(x(!0), g(f, null, w(D(Z), (e) => (x(), g("li", {
							key: e.key,
							class: "flex flex-wrap items-center gap-2 text-sm",
							"data-testid": "almanac-compare-document"
						}, [
							_("span", xe, E(e.slug), 1),
							y(t, { status: e.status }, null, 8, ["status"]),
							_("span", Se, E(D(s)("almanac.generations.chunk_counts", {
								from: e.from,
								to: e.to
							})), 1)
						]))), 128))], 8, be)) : h("", !0)
					])]),
					_: 1
				})
			], 64)) : (x(), m(o, {
				key: 1,
				class: "h-32"
			}))]);
		};
	}
}), B = /* @__PURE__ */ b({
	__name: "generations",
	setup(e) {
		let { t } = k();
		return d({ title: () => t("almanac.generations.title") }), (e, n) => {
			let r = o, i = l, a = s;
			return x(), m(a, null, {
				header: O(() => [y(r, { title: D(t)("almanac.generations.title") }, null, 8, ["title"])]),
				body: O(() => [y(i, { "screen-key": "almanac.generations" }, {
					default: O(() => [y(z)]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { B as default };
