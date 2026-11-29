# LLM integration (optional AI)

**Summary.** LLM integration adds automatic draft recommendations from field photos and checklist answers. AI output is always a draft that the technical admin must review and approve.

**Who can use it:** the superadmin (`settings.manage` permission). This topic only appears while AI is available.

## Steps

1. Open **Settings** and choose the **LLM Integration** tab.
2. Under **Provider connection**, pick a **Provider** (OpenAI, OpenRouter, Groq, or a compatible custom endpoint), then adjust **Base URL** if needed.
3. Fill in **Model name**, for example `gpt-4o-mini`. The model must accept image input.
4. Under **API key**, paste the key from the provider. The key is stored encrypted and only the last 4 characters are displayed.
5. Tick **Enable AI option**, then select **Save settings**.
6. Select **Test connection**. The system sends one small request without any case data and records the result in the audit log.
7. Open a case whose checklist already has answers. While AI is available, the **Analyse with AI** card appears with the **Analyse with AI** button.

## Expected result

The **Status** section shows the last test time. AI output is saved as a draft marked **AI suggestion**, together with the selected guideline and notes. Core features keep working without AI.

## Common problems

- **Symptom:** AI settings stay inactive after saving. **Solution:** make sure the **API key** is readable, **Model name** is filled in, and the provider is supported.
- **Symptom:** **Test connection** fails. **Solution:** check that **Base URL** has no `/chat/completions` suffix, then check the key status in the provider dashboard.
- **Symptom:** the **Analyse with AI** card does not appear on a case. **Solution:** AI must be active and the case checklist must already contain answers.
- **Symptom:** the analysis fails midway. **Solution:** try once more; if it still fails, write the recommendation manually because the main flow does not depend on AI.

## See also

- [Paint system recommendation](guide:rekomendasi-sistem-cat)
- [Reading the audit log](guide:audit-log)
- [Help and support](guide:bantuan)
