import { c as e, i as t, l as n, p as r, s as i } from "./almanac-SQP2XJpl.js";
import { UButton as a, UCard as o, UDashboardNavbar as s, UDashboardPanel as c, UEmpty as l, USkeleton as u, UTable as ee } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as d, AtriumNoAccess as f, AtriumState as p, atriumStatus as m, useHead as h } from "@refactor-circus/atrium";
import { Fragment as te, computed as g, createBlock as _, createCommentVNode as v, createElementBlock as y, createElementVNode as b, createTextVNode as x, createVNode as S, defineComponent as C, openBlock as w, ref as T, shallowRef as E, toDisplayString as D, unref as O, withCtx as k } from "vue";
import { useI18n as A } from "vue-i18n";
import { useRoute as ne, useRouter as re } from "vue-router";
// src/components/AlmanacEvals.vue?vue&type=script&setup=true&lang.ts
var ie = {
	class: "flex flex-col gap-5",
	"data-testid": "almanac-evals"
}, ae = { class: "flex flex-col" }, oe = { class: "font-medium" }, se = {
	key: 0,
	class: "text-xs text-muted"
}, j = { class: "font-mono text-xs" }, M = { class: "tabular-nums" }, N = { class: "font-medium" }, P = { class: "flex flex-col" }, F = { class: "font-mono text-xs" }, I = {
	key: 0,
	class: "text-xs text-muted"
}, L = {
	class: "font-semibold tabular-nums",
	"data-testid": "almanac-run-primary"
}, R = {
	class: "text-xs tabular-nums",
	"data-testid": "almanac-run-metrics"
}, z = { class: "text-xs tabular-nums" }, B = { class: "tabular-nums" }, V = /* @__PURE__ */ C({
	__name: "AlmanacEvals",
	setup(s) {
		let { t: c, locale: d } = A(), h = ne(), C = re(), V = r(), H = E([]), U = E([]), W = T(typeof h.query.set == "string" ? h.query.set : ""), G = T(!1), K = T(!1), q = T(!1), J = T(!1), Y = T(!1), ce = g(() => new Intl.DateTimeFormat(d.value, {
			dateStyle: "medium",
			timeStyle: "short"
		})), X = g(() => H.value.find((e) => e.set === W.value) ?? null), le = [
			"latency_p50_ms",
			"latency_p95_ms",
			"queries"
		], ue = g(() => [
			{
				id: "set",
				header: c("almanac.evals.set")
			},
			{
				id: "collection",
				header: c("almanac.evals.collection")
			},
			{
				id: "level",
				header: c("almanac.evals.level")
			},
			{
				id: "primary",
				header: c("almanac.evals.primary_metric")
			},
			{
				id: "queries",
				header: c("almanac.evals.queries")
			},
			{
				id: "runs",
				header: c("almanac.evals.runs")
			}
		]), de = g(() => [
			{
				id: "created",
				header: c("almanac.evals.ran_at")
			},
			{
				id: "target",
				header: c("almanac.evals.target")
			},
			{
				id: "primary",
				header: X.value?.primary_metric ?? c("almanac.evals.primary_metric")
			},
			{
				id: "metrics",
				header: c("almanac.evals.other_metrics")
			},
			{
				id: "latency",
				header: c("almanac.evals.latency")
			},
			{
				id: "queries",
				header: c("almanac.evals.queries")
			}
		]);
		function Z(e) {
			let t = X.value?.primary_metric;
			return Object.entries(n(e)).filter(([e]) => e !== t && !le.includes(e)).map(([e, t]) => `${e} ${i(t)}`).join(" · ") || "—";
		}
		async function Q() {
			if (!V) G.value = !0;
			else {
				try {
					H.value = t(await V.GET("/evals")).data, K.value = !1, q.value = !1;
				} catch (e) {
					let t = m(e);
					q.value = t === 403, K.value = t !== 403;
				} finally {
					G.value = !0;
				}
				X.value && await $();
			}
		}
		async function $() {
			if (J.value = !1, V && X.value) try {
				U.value = t(await V.GET("/evals/{set}/runs", { params: { path: { set: X.value.set } } })).data, Y.value = !1;
			} catch {
				U.value = [], Y.value = !0;
			} finally {
				J.value = !0;
			}
		}
		async function fe(e) {
			W.value = e, await C.replace({ query: {
				...h.query,
				set: e
			} }), await $();
		}
		return Q(), (t, r) => {
			let s = f, d = u, m = a, h = p, g = l, C = ee, T = o;
			return w(), y("div", ie, [O(q) ? (w(), _(s, { key: 0 })) : O(G) ? O(K) ? (w(), _(h, {
				key: 2,
				kind: "error",
				title: O(c)("almanac.evals.load_failed"),
				"data-testid": "almanac-load-error"
			}, {
				default: k(() => [S(m, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-refresh-cw",
					label: O(c)("almanac.retry"),
					"data-testid": "almanac-retry",
					onClick: r[0] ||= (e) => Q()
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : (w(), y(te, { key: 3 }, [S(C, {
				data: O(H),
				columns: O(ue),
				caption: O(c)("almanac.evals.sets"),
				class: "rounded-md border border-default",
				"data-testid": "almanac-sets-table"
			}, {
				empty: k(() => [S(g, {
					icon: "i-lucide-flask-conical",
					title: O(c)("almanac.evals.no_sets"),
					variant: "naked",
					"data-testid": "almanac-no-sets"
				}, null, 8, ["title"])]),
				"set-cell": k(({ row: e }) => [b("span", ae, [b("span", oe, D(e.original.set), 1), e.original.description ? (w(), y("span", se, D(e.original.description), 1)) : v("", !0)])]),
				"level-cell": k(({ row: e }) => [x(D(O(c)(`almanac.evals.level_${e.original.level}`)), 1)]),
				"primary-cell": k(({ row: e }) => [b("span", j, D(e.original.primary_metric), 1)]),
				"queries-cell": k(({ row: e }) => [b("span", M, D(e.original.queries ?? "—"), 1)]),
				"runs-cell": k(({ row: e }) => [S(m, {
					size: "sm",
					variant: e.original.set === O(W) ? "solid" : "outline",
					icon: "i-lucide-list",
					label: O(c)("almanac.evals.show_runs"),
					"aria-label": O(c)("almanac.evals.show_runs_of", { set: e.original.set }),
					"aria-pressed": e.original.set === O(W),
					"data-testid": "almanac-show-runs",
					onClick: (t) => fe(e.original.set)
				}, null, 8, [
					"variant",
					"label",
					"aria-label",
					"aria-pressed",
					"onClick"
				])]),
				_: 1
			}, 8, [
				"data",
				"columns",
				"caption"
			]), O(X) ? (w(), _(T, {
				key: 0,
				"data-testid": "almanac-runs"
			}, {
				header: k(() => [b("h2", N, D(O(c)("almanac.evals.runs_of", { set: O(X).set })), 1)]),
				default: k(() => [O(J) ? O(Y) ? (w(), _(h, {
					key: 1,
					kind: "error",
					compact: "",
					title: O(c)("almanac.evals.runs_failed"),
					"data-testid": "almanac-runs-error"
				}, {
					default: k(() => [S(m, {
						size: "sm",
						variant: "outline",
						icon: "i-lucide-refresh-cw",
						label: O(c)("almanac.retry"),
						onClick: r[1] ||= (e) => $()
					}, null, 8, ["label"])]),
					_: 1
				}, 8, ["title"])) : (w(), _(C, {
					key: 2,
					data: O(U),
					columns: O(de),
					caption: O(c)("almanac.evals.runs_of", { set: O(X).set }),
					"data-testid": "almanac-runs-table"
				}, {
					empty: k(() => [S(g, {
						icon: "i-lucide-flask-conical",
						title: O(c)("almanac.evals.no_runs"),
						variant: "naked",
						size: "sm",
						"data-testid": "almanac-no-runs"
					}, null, 8, ["title"])]),
					"created-cell": k(({ row: e }) => [x(D(O(ce).format(new Date(e.original.created_at))), 1)]),
					"target-cell": k(({ row: e }) => [b("span", P, [b("span", F, D(e.original.target), 1), e.original.generation ? (w(), y("span", I, D(O(c)("almanac.evals.generation", { generation: e.original.generation })), 1)) : v("", !0)])]),
					"primary-cell": k(({ row: e }) => [b("span", L, D(O(i)(O(n)(e.original)[O(X).primary_metric])), 1)]),
					"metrics-cell": k(({ row: e }) => [b("span", R, D(Z(e.original)), 1)]),
					"latency-cell": k(({ row: t }) => [b("span", z, D(O(c)("almanac.evals.latency_value", {
						p50: O(e)(O(n)(t.original).latency_p50_ms),
						p95: O(e)(O(n)(t.original).latency_p95_ms)
					})), 1)]),
					"queries-cell": k(({ row: e }) => [b("span", B, D(O(i)(O(n)(e.original).queries)), 1)]),
					_: 1
				}, 8, [
					"data",
					"columns",
					"caption"
				])) : (w(), _(d, {
					key: 0,
					class: "h-24"
				}))]),
				_: 1
			})) : v("", !0)], 64)) : (w(), _(d, {
				key: 1,
				class: "h-32"
			}))]);
		};
	}
}), H = /* @__PURE__ */ C({
	__name: "evals",
	setup(e) {
		let { t } = A();
		return h({ title: () => t("almanac.evals.title") }), (e, n) => {
			let r = s, i = d, a = c;
			return w(), _(a, null, {
				header: k(() => [S(r, { title: O(t)("almanac.evals.title") }, null, 8, ["title"])]),
				body: k(() => [S(i, { "screen-key": "almanac.evals" }, {
					default: k(() => [S(V)]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { H as default };
