import { a as e, l as t, s as n } from "./chunks/almanac-SQP2XJpl.js";
import { t as r } from "./chunks/AlmanacStatusBadge-BSyB5x5X.js";
import { UEmpty as i, ULink as a, USkeleton as o } from "@refactor-circus/atrium/ui";
import { AtriumErrorCard as s, AtriumNoAccess as c, defineAtriumModule as l, integrationData as u, mergeAtriumMessages as d, useAtriumIntegration as f, useIntegrationQuery as p } from "@refactor-circus/atrium";
import { Fragment as m, computed as h, createBlock as g, createCommentVNode as _, createElementBlock as v, createElementVNode as y, createTextVNode as b, createVNode as x, defineComponent as S, openBlock as C, renderList as w, toDisplayString as T, unref as E, withCtx as D } from "vue";
import { useI18n as O } from "vue-i18n";
// src/components/useAlmanacWidgets.ts
function k() {
	return p("almanac", "almanac.library.overview", async (e) => {
		let t = u(await e.GET("/collections")).data;
		return Promise.all(t.map(async (t) => ({
			collection: t,
			documents: u(await e.GET("/documents", { params: { query: {
				collection: t.collection,
				per_page: 1
			} } })).meta.total
		})));
	});
}
function A() {
	return p("almanac", "almanac.generations.index", async (e) => u(await e.GET("/generations")).data);
}
function ee() {
	return p("almanac", "almanac.evals.latest", async (e) => {
		let t = u(await e.GET("/evals")).data;
		return (await Promise.all(t.map(async (t) => {
			let n = u(await e.GET("/evals/{set}/runs", { params: { path: { set: t.set } } })).data[0];
			return n === void 0 ? null : {
				set: t,
				run: n
			};
		}))).filter((e) => e !== null).sort((e, t) => Date.parse(t.run.created_at) - Date.parse(e.run.created_at))[0] ?? null;
	});
}
// src/components/AlmanacLatestEvalRun.vue?vue&type=script&setup=true&lang.ts
var j = {
	class: "flex flex-col gap-3",
	"data-testid": "almanac-latest-eval-run"
}, M = { class: "text-sm font-medium" }, N = {
	key: 4,
	class: "flex flex-col gap-1 text-sm",
	"data-testid": "almanac-latest-run"
}, P = { class: "flex items-baseline gap-2" }, F = { class: "text-muted" }, I = {
	class: "text-lg font-semibold tabular-nums",
	"data-testid": "almanac-latest-primary"
}, L = { class: "text-muted" }, R = /* @__PURE__ */ S({
	__name: "AlmanacLatestEvalRun",
	props: {
		data: {},
		settings: {}
	},
	setup(e) {
		let { t: r, locale: l } = O(), { data: u, status: d, forbidden: f } = ee(), p = h(() => new Intl.DateTimeFormat(l.value, {
			dateStyle: "medium",
			timeStyle: "short"
		}));
		return (e, l) => {
			let m = c, h = s, _ = o, S = i, w = a;
			return C(), v("div", j, [y("p", M, T(E(r)("almanac.widgets.latest_eval_run")), 1), E(f) ? (C(), g(m, {
				key: 0,
				compact: ""
			})) : E(d) === "error" ? (C(), g(h, {
				key: 1,
				message: E(r)("atrium.widget.failed")
			}, null, 8, ["message"])) : E(d) !== "success" && E(u) === null ? (C(), g(_, {
				key: 2,
				class: "h-10"
			})) : E(u) === null ? (C(), g(S, {
				key: 3,
				icon: "i-lucide-flask-conical",
				title: E(r)("almanac.widgets.no_runs"),
				size: "xs",
				variant: "naked",
				"data-testid": "almanac-no-runs"
			}, null, 8, ["title"])) : (C(), v("div", N, [
				x(w, {
					to: `/almanac/evals?set=${encodeURIComponent(E(u).set.set)}`,
					class: "font-medium underline-offset-2 hover:underline"
				}, {
					default: D(() => [b(T(E(u).set.set), 1)]),
					_: 1
				}, 8, ["to"]),
				y("span", P, [y("span", F, T(E(u).set.primary_metric), 1), y("span", I, T(E(n)(E(t)(E(u).run)[E(u).set.primary_metric])), 1)]),
				y("span", L, T(E(r)("almanac.widgets.ran_against", {
					target: E(u).run.target,
					at: E(p).format(new Date(E(u).run.created_at))
				})), 1)
			]))]);
		};
	}
}), z = {
	class: "flex flex-col gap-3",
	"data-testid": "almanac-library-overview"
}, B = { class: "text-sm font-medium" }, V = {
	key: 4,
	class: "flex flex-col gap-2"
}, H = { class: "shrink-0 font-semibold tabular-nums" }, U = /* @__PURE__ */ S({
	__name: "AlmanacLibraryOverview",
	props: {
		data: {},
		settings: {}
	},
	setup(e) {
		let { t } = O(), { data: n, status: r, forbidden: l } = k();
		return (e, u) => {
			let d = c, f = s, p = o, h = i, _ = a;
			return C(), v("div", z, [y("p", B, T(E(t)("almanac.widgets.library_overview")), 1), E(l) ? (C(), g(d, {
				key: 0,
				compact: ""
			})) : E(r) === "error" ? (C(), g(f, {
				key: 1,
				message: E(t)("atrium.widget.failed")
			}, null, 8, ["message"])) : E(n) === null ? (C(), g(p, {
				key: 2,
				class: "h-10"
			})) : E(n).length === 0 ? (C(), g(h, {
				key: 3,
				icon: "i-lucide-library",
				title: E(t)("almanac.widgets.no_collections"),
				size: "xs",
				variant: "naked",
				"data-testid": "almanac-no-collections"
			}, null, 8, ["title"])) : (C(), v("ul", V, [(C(!0), v(m, null, w(E(n), (e) => (C(), v("li", {
				key: e.collection.collection,
				class: "flex items-center justify-between gap-2 text-sm",
				"data-testid": "almanac-collection-count"
			}, [x(_, {
				to: `/almanac/library?collection=${encodeURIComponent(e.collection.collection)}`,
				class: "truncate underline-offset-2 hover:underline"
			}, {
				default: D(() => [b(T(e.collection.label), 1)]),
				_: 2
			}, 1032, ["to"]), y("span", H, T(E(t)("almanac.widgets.document_count", e.documents)), 1)]))), 128))]))]);
		};
	}
}), W = {
	class: "flex flex-col gap-3",
	"data-testid": "almanac-live-generation"
}, G = { class: "text-sm font-medium" }, K = {
	key: 4,
	class: "flex flex-col gap-1 text-sm",
	"data-testid": "almanac-live"
}, q = { class: "flex items-center gap-2" }, J = { class: "truncate font-mono font-medium" }, Y = { class: "text-muted" }, X = {
	key: 0,
	class: "text-muted"
}, Z = {
	key: 5,
	class: "text-sm text-muted",
	"data-testid": "almanac-building"
}, Q = /* @__PURE__ */ S({
	__name: "AlmanacLiveGeneration",
	props: {
		data: {},
		settings: {}
	},
	setup(e) {
		let { t, locale: n } = O(), { data: l, status: u, forbidden: d } = A(), f = h(() => l.value?.find((e) => e.status === "live") ?? null), p = h(() => l.value?.filter((e) => e.status === "building").length ?? 0), m = h(() => new Intl.DateTimeFormat(n.value, {
			dateStyle: "medium",
			timeStyle: "short"
		}));
		return (e, n) => {
			let h = c, S = s, w = o, O = i, k = a;
			return C(), v("div", W, [
				y("p", G, T(E(t)("almanac.widgets.live_generation")), 1),
				E(d) ? (C(), g(h, {
					key: 0,
					compact: ""
				})) : E(u) === "error" ? (C(), g(S, {
					key: 1,
					message: E(t)("atrium.widget.failed")
				}, null, 8, ["message"])) : E(l) === null ? (C(), g(w, {
					key: 2,
					class: "h-10"
				})) : E(f) === null ? (C(), g(O, {
					key: 3,
					icon: "i-lucide-layers",
					title: E(t)("almanac.widgets.no_live_generation"),
					size: "xs",
					variant: "naked",
					"data-testid": "almanac-no-live"
				}, null, 8, ["title"])) : (C(), v("div", K, [
					y("span", q, [y("span", J, T(E(f).name), 1), x(r, { status: E(f).status }, null, 8, ["status"])]),
					y("span", Y, T(E(t)("almanac.generations.alias", { alias: E(f).alias })), 1),
					E(f).pointed_at ? (C(), v("span", X, T(E(t)("almanac.widgets.pointed_since", { at: E(m).format(new Date(E(f).pointed_at)) })), 1)) : _("", !0)
				])),
				E(p) > 0 ? (C(), v("p", Z, [x(k, {
					to: "/almanac/generations",
					class: "underline-offset-2 hover:underline"
				}, {
					default: D(() => [b(T(E(t)("almanac.widgets.building", E(p))), 1)]),
					_: 1
				})])) : _("", !0)
			]);
		};
	}
});
// src/components/search.ts
async function te(t, { limit: n }) {
	let { client: r } = f("almanac");
	return r ? u(await r.POST("/search", { body: {
		query: t,
		size: n
	} })).results.slice(0, n).map((t) => ({
		title: t.title,
		subtitle: t.passages[0]?.citation.label ?? t.collection,
		icon: "i-lucide-file-text",
		group: null,
		link: {
			path: e(t.document, t.collection),
			external: !1
		}
	})) : [];
}
var ne = { almanac: {
	retry: "Retry",
	cancel: "Cancel",
	forbidden: "You may not do this.",
	status: {
		none: "No status",
		draft: "Draft",
		published: "Published",
		withdrawn: "Withdrawn",
		pending: "Pending",
		parsing: "Parsing",
		parsed: "Parsed",
		chunked: "Chunked",
		indexed: "Indexed",
		unparseable: "Could not parse",
		failed: "Failed",
		superseded: "Superseded",
		building: "Building",
		live: "Live",
		retired: "Retired",
		match: "Match",
		missing: "Missing",
		"missing-unpublished": "Missing, unpublished",
		extra: "Extra",
		"chunk-count-differs": "Chunk count differs",
		"content-differs": "Content differs"
	},
	collection_kind: {
		documents: "Documents",
		directory: "Directory"
	},
	visibility: {
		public: "Public",
		internal: "Internal",
		restricted: "Restricted"
	},
	source_type: {
		url: "URL",
		disk: "Disk",
		tarmac: "Tarmac",
		inline: "Inline"
	},
	mode: {
		hybrid: "Hybrid (reciprocal rank fusion)",
		lexical: "Lexical (BM25)",
		semantic: "Semantic",
		linear: "Linear (weighted scores)"
	},
	expand: {
		none: "The matched chunk",
		neighbors: "With its neighbours",
		section: "The whole section"
	},
	library: {
		title: "Library",
		collections: "Collections",
		default: "Default",
		show_documents: "Show documents",
		show_documents_of: "Show the documents of {collection}",
		filter_label: "Filter documents",
		search: "Title or slug",
		collection: "Collection",
		all_collections: "All collections",
		status: "Status",
		all_statuses: "All statuses",
		filter: "Filter",
		reset: "Reset",
		documents: "Documents",
		document: "Document",
		version: "Version",
		chunks: "Chunks",
		updated: "Updated",
		none: "No documents match.",
		load_failed: "The documents could not be loaded."
	},
	document: {
		heading: "Document",
		not_found: "This document does not exist, or you may not read it.",
		load_failed: "The document could not be loaded.",
		slug: "Slug",
		collection: "Collection",
		status: "Status",
		visibility: "Visibility",
		language: "Language",
		source: "Source",
		mime_type: "Type",
		file: "File",
		current_version: "Current version",
		chunk_count: "Chunks",
		owners: "Owners",
		terms: "Terms",
		effective_at: "Effective",
		expires_at: "Expires",
		external: "External record",
		updated_at: "Updated",
		id: "ID",
		versions: "Versions",
		no_versions: "No content versions yet.",
		version: "Version",
		version_status: "Ingest",
		page_count: "Pages",
		chunks_written: "Chunks written",
		chunks_of: "{written} of {count}",
		pipeline: "Parser and chunker",
		indexed_at: "Indexed"
	},
	chunks: {
		title: "Chunks",
		version: "Version",
		current_version: "Current version",
		count: "No chunks | {n} chunk | {n} chunks",
		tokens: "{n} token | {n} tokens",
		none: "This version has no stored chunks.",
		load_failed: "The chunks could not be loaded."
	},
	ingest: {
		title: "Ingest",
		description: "Write the document's stored chunks to the index now, or rebuild them first.",
		reparse: "Parse again",
		reparse_hint: "Start a new parse run; the document is written when it settles.",
		rechunk: "Chunk again",
		rechunk_hint: "Re-chunk the stored parse before writing.",
		submit: "Ingest now",
		outcome: {
			written: "Written: {written} chunks written, {unchanged} unchanged, {removed} removed.",
			rechunked: "Re-chunked and written: {written} chunks written, {unchanged} unchanged, {removed} removed.",
			started: "A parse run started; the document is written when it finishes.",
			removed: "The document is not published, so its {removed} chunks left search.",
			skipped: "Nothing to ingest: the document has no version yet."
		}
	},
	search: {
		title: "Search playground",
		form_label: "Search the library",
		kind: "Run",
		kind_documents: "Search documents",
		kind_passages: "Retrieve passages",
		query: "Query",
		collection: "Collection",
		default_collection: "Default collection",
		mode: "Mode",
		default_mode: "Configured default",
		expand: "Passage context",
		rerank: "Rerank",
		rerank_hint: "Rerank the first results with the configured reranker.",
		facet_value: "{value} ({count})",
		boost_legend: "{label} (ranks higher)",
		submit: "Search",
		retrieve: "Retrieve",
		found_documents: "No documents found ({mode}) | {count} document found ({mode}) | {count} documents found ({mode})",
		found_passages: "No passages retrieved ({mode}) | {count} passage retrieved ({mode}) | {count} passages retrieved ({mode})",
		reranked: "reranked",
		rerank_failed: "Reranking failed; the results are in first-stage order.",
		results: "Results",
		no_results: "No documents match.",
		score: "score {score}",
		passages: "Passages",
		no_passages: "No passages match.",
		passage_truncated: "(cut short)",
		truncated: "Some passages were left out to fit the token budget.",
		sources: "Sources"
	},
	evals: {
		title: "Evals",
		sets: "Eval sets",
		set: "Set",
		collection: "Collection",
		level: "Judges",
		level_document: "Documents",
		level_chunk: "Chunks",
		primary_metric: "Primary metric",
		queries: "Queries",
		runs: "Runs",
		show_runs: "Show runs",
		show_runs_of: "Show the runs of {set}",
		runs_of: "Runs of {set}",
		ran_at: "Ran",
		target: "Target",
		generation: "Generation {generation}",
		other_metrics: "Other metrics",
		latency: "Latency (p50 / p95)",
		latency_value: "{p50} / {p95} ms",
		no_sets: "No eval sets yet.",
		no_runs: "This set has not run yet.",
		load_failed: "The eval sets could not be loaded.",
		runs_failed: "The runs could not be loaded."
	},
	generations: {
		title: "Index generations",
		name: "Generation",
		alias: "Alias {alias}",
		status: "Status",
		pipeline: "Pipeline",
		pointed_at: "Pointed",
		created_at: "Created",
		actions: "Actions",
		none: "No index generations yet.",
		load_failed: "The index generations could not be loaded.",
		point: "Point alias here",
		point_at: "Point the alias at {name}",
		point_description: "Readers of {alias} switch to this generation; the live one retires. The eval gate must pass unless skipped.",
		force: "Skip the eval gate",
		force_hint: "Point even if the generation scores worse than the live one.",
		point_confirm: "Point the alias",
		pointed: "{alias} now points at {name}.",
		compare: "Compare two generations",
		compare_description: "Compare the chunks two indexes hold for a sample of documents.",
		from: "From",
		to: "To",
		coverage_only: "Compare coverage only",
		compare_submit: "Compare",
		compared: "{from} compared with {to}:",
		compare_truncated: "The comparison was cut short; not every sampled document was compared.",
		differing: "Documents that differ",
		chunk_counts: "{from} → {to} chunks"
	},
	widgets: {
		library_overview: "Library",
		no_collections: "No collections are configured.",
		document_count: "No documents | {n} document | {n} documents",
		live_generation: "Live index generation",
		no_live_generation: "No generation is live.",
		pointed_since: "Live since {at}",
		building: "{n} generation building | {n} generations building",
		latest_eval_run: "Latest eval run",
		no_runs: "No eval has run yet.",
		ran_against: "Against {target}, {at}"
	}
} }, re = [
	{
		path: "/almanac/library",
		name: "almanac-library",
		component: () => import("./chunks/library-CxviOcyt.js")
	},
	{
		path: "/almanac/documents/:document",
		name: "almanac-documents-document",
		component: () => import("./chunks/_document_-DvsHsz1-.js")
	},
	{
		path: "/almanac/search",
		name: "almanac-search",
		component: () => import("./chunks/search-DmxeJ50-.js")
	},
	{
		path: "/almanac/evals",
		name: "almanac-evals",
		component: () => import("./chunks/evals-BX4KbSV4.js")
	},
	{
		path: "/almanac/generations",
		name: "almanac-generations",
		component: () => import("./chunks/generations-Ds5ZranG.js")
	}
], $ = {
	"almanac.library": "almanac-library",
	"almanac.document": "almanac-documents-document",
	"almanac.search": "almanac-search",
	"almanac.evals": "almanac-evals",
	"almanac.generations": "almanac-generations"
}, ie = l({
	key: "almanac",
	routes: re,
	screens: $,
	widgets: {
		"almanac.library-overview": U,
		"almanac.live-generation": Q,
		"almanac.latest-eval-run": R
	},
	searchSources: { almanac: te },
	messages: { en: d(ne) }
});
export { ie as default, $ as screens };
