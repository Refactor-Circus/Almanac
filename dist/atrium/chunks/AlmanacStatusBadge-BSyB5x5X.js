import { f as e } from "./almanac-SQP2XJpl.js";
import { UBadge as t } from "@refactor-circus/atrium/ui";
import { computed as n, createBlock as r, defineComponent as i, openBlock as a, unref as o } from "vue";
import { useI18n as s } from "vue-i18n";
// src/components/AlmanacStatusBadge.vue
var c = /* @__PURE__ */ i({
	__name: "AlmanacStatusBadge",
	props: { status: {} },
	setup(i) {
		let c = i, { t: l, te: u } = s(), d = n(() => {
			let e = c.status ?? "none", t = `almanac.status.${e}`;
			return u(t) ? l(t) : e;
		});
		return (n, i) => {
			let s = t;
			return a(), r(s, {
				color: o(e)(c.status),
				variant: "subtle",
				label: o(d),
				"data-status": c.status ?? "none",
				"data-testid": "almanac-status"
			}, null, 8, [
				"color",
				"label",
				"data-status"
			]);
		};
	}
});
export { c as t };
