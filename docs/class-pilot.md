# ClassPilot AI

ClassPilot is an optional server-side AI integration inside the Watersprings dashboard. It supports Gemini, Groq, and OpenRouter and provides separate teacher, student, and family experiences while reusing the school's classes, subjects, teacher assignments, student enrolments, parent links, published curricula, and result-publication rules.

## Setup

1. Set `CLASS_PILOT_ENABLED=true`, choose `CLASS_PILOT_PROVIDER=gemini`, `groq`, or `openrouter`, and add the matching provider key to the server `.env`. Keep it server-side.
2. Configure a model available to that provider account. Optionally change request limits, timeouts, or retention settings documented in `.env.example`.
3. Run `php artisan migrate --no-interaction`.
4. Run `php artisan permissions:sync-matrix --no-interaction` so existing roles receive the new scoped permissions.
5. Run `npm run build` and clear/rebuild application caches for the deployment environment.

When disabled or when every provider key is missing, the workspace deliberately shows a setup-required state and does not fabricate content. Automated tests should mock `App\Services\ClassPilot\Contracts\AiProvider`; they never require live provider access.

Set `CLASS_PILOT_FALLBACK_ENABLED=true` to enable provider continuity. The published **Website Settings > Default AI platform** choice is tried first for that school. Groq falls back to OpenRouter, OpenRouter falls back to Groq, and Gemini remains the final compatible option when its key is configured. A fallback attempt receives the same bounded server-side request; provider keys are never exposed to the browser or sent to another provider.

The configured Gemini default in this repository is `gemini-3.8-flash`. Model availability is provider/account specific; override it when the configured account does not expose that model.

### Groq

Set `CLASS_PILOT_PROVIDER=groq`, add `GROQ_API_KEY`, and optionally override `GROQ_MODEL`. The default Groq model is `openai/gpt-oss-20b`. ClassPilot uses Groq's OpenAI-compatible chat-completions endpoint with JSON output.

### OpenRouter

Add `OPENROUTER_API_KEY` and optionally override `OPENROUTER_MODEL` or `OPENROUTER_BASE_URL`. The default model is `openai/gpt-oss-20b`. OpenRouter uses its OpenAI-compatible chat-completions endpoint with JSON or JSON Schema output. Keep account routing, privacy, credit, and spending-limit controls configured in the OpenRouter workspace.

## Data and safety boundaries

- Generated teacher material is stored as a draft. Approval is explicit and does not publish an assignment, exam, or answer key.
- Student practice attempts are separate from official results and never update marks.
- Family requests resolve the selected child through the existing parent relationship and accept only approved results whose term has been published.
- Prompts contain bounded curriculum excerpts and the minimum selected record data. Logs contain identifiers and error classes, not prompt or response bodies.
- `CLASS_PILOT_RETENTION_DAYS` controls the scheduled daily pruning of expired ClassPilot conversations. Keep the Laravel scheduler running in the deployment environment; operators can also run `php artisan classpilot:prune-conversations --days=90` manually when required.
- AI output is educational guidance, not an official school statement, human teacher, or counsellor.

ClassPilot access is controlled by `access classpilot` plus the role-specific teacher, student, or family permission. Teacher approvals are audit logged. Provider credentials, prompts, responses, and unpublished school data must never be moved into browser-side JavaScript.
