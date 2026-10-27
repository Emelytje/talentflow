# Weekly dev summary — n8n + GitHub + Claude

An importable n8n workflow that, every **Friday at 17:00**, collects a GitHub
repository's activity for the past week (commits, merged PRs, closed issues),
asks **Claude** to turn it into a short narrative summary in **English or French**,
and posts it to a **Discord or Slack** channel through an incoming webhook.

```
Every Friday 17:00 ─┐
Run now (test) ─────┴─▶ Config ─▶ Prepare run ─▶ Fetch commits ─▶ Fetch merged PRs ─▶ Fetch closed issues
                                                                                              │
          Send to webhook ◀─ Format for channel ◀─ Claude: write summary ◀─ Build Claude request ◀┘
```

File: [`weekly-dev-summary.json`](weekly-dev-summary.json)

## Setup (5 steps)

1. **Import** — in n8n: *Workflows → Import from File* → `weekly-dev-summary.json`.
2. **Configure** — open the **Config** node and set:

   | Field             | Value                                                        |
   |-------------------|--------------------------------------------------------------|
   | `githubRepo`      | `owner/repo`                                                 |
   | `deliveryChannel` | `discord` or `slack`                                         |
   | `webhookUrl`      | Discord: *Channel settings → Integrations → Webhooks* · Slack: an [incoming webhook](https://api.slack.com/messaging/webhooks) |
   | `language`        | `EN` or `FR`                                                 |

3. **GitHub credential** — on *Fetch commits*, select/create a **GitHub API** credential
   (a fine-grained personal access token with read-only *Contents*, *Issues* and
   *Pull requests* access to the repo). Pick the same credential on *Fetch merged PRs*
   and *Fetch closed issues*.
4. **Claude credential** — on *Claude: write summary*, create a **Header Auth** credential
   with **Name** `x-api-key` and **Value** your key from
   [console.anthropic.com](https://console.anthropic.com/settings/keys).
5. **Test & activate** — click **Execute workflow** (runs via *Run now*), check the
   message in your channel, then **Publish** the workflow (called **Active** in n8n 1.x).

The schedule fires in the workflow's time zone (*Workflow → Settings → Timezone*,
defaults to the instance's `GENERIC_TIMEZONE`). Change day/hour in the
*Every Friday 17:00* node.

## Optional settings (Config node)

| Field          | Default             | Notes                                                           |
|----------------|---------------------|-----------------------------------------------------------------|
| `lookbackDays` | `7`                 | Size of the reporting window.                                   |
| `claudeModel`  | `claude-sonnet-5-5` | Any Messages API model id.                                      |
| `maxTokens`    | `4000`              | Output cap for the summary.                                     |
| `effort`       | `medium`            | `low`/`medium`/`high`; clear it for models without effort support. |

> **Model note:** the bounty spec names `claude-sonnet-4-20250514`. Anthropic retired
> that model on 2026-06-15, so requests to it now fail. The workflow defaults to the
> current Sonnet, `claude-sonnet-5-5`; set `claudeModel` if you want a different one.

## How it works

- **Data** — commits on the default branch come from `GET /repos/{repo}/commits?since&until`;
  merged PRs and closed issues come from the search API
  (`is:pr is:merged merged:>=…`, `is:issue is:closed closed:>=…`). Every request
  pages through results 100 at a time (up to 10 pages).
- **Prompt** — *Build Claude request* compacts everything into a digest (commit
  subjects, PR/issue titles, labels and a short excerpt of each description) and
  instructs Claude to write a themed 200-400 word narrative that only uses facts
  from the data and cites `#numbers`. A week with no activity gets a one-line note.
- **Delivery** — *Format for channel* adds a header with the date range and counts,
  converts Markdown to Slack *mrkdwn* when needed, splits long texts (Discord's
  2000-character limit) into several messages, and disables Discord `@everyone`/role
  pings and link embeds.
- **Resilience** — the Claude and webhook calls retry up to 3 times; config errors
  (bad repo, missing webhook, unknown language) stop the run with a clear message
  in the *Prepare run* node; a Claude refusal or an empty answer also fails loudly
  instead of posting an empty message.

## Testing

Tested on **n8n 2.44.7** (self-hosted, Node 24): imported `weekly-dev-summary.json`,
ran it from the editor with **Execute workflow**, and every node finished successfully:

![Successful execution in n8n](screenshots/test-execution.png)

In that test the GitHub, Anthropic and webhook URLs pointed at a local mock server
(the test machine had no GitHub token or Anthropic key). The mock checked the requests
the workflow sends: GitHub auth header, `since`/`until` window, search queries,
pagination (130 commits over 2 pages), duplicate PRs removed, `x-api-key` and
`anthropic-version` headers, the Messages API body, and Discord payloads split under
2000 characters with mentions disabled. The Slack + `FR` path and an empty week
(no commits, PRs or issues) were run the same way and also succeeded. The first run
against the real GitHub, Claude and Discord/Slack APIs happens when you test with your
own credentials in step 5.

## Example output (Discord)

> 📊 **Weekly dev summary — owner/repo** (20 Oct 2026 → 27 Oct 2026)
> *130 commits · 2 PRs merged · 1 issues closed · 2 contributors*
>
> **Overview**
> A busy week: two features shipped (#41, #42) and bug #7 was fixed …
