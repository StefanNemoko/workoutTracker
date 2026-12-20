# Food tracking

Scan a product's barcode, see its calories, and log how many grams were eaten. Part of the workout tracker rather than a separate app, so food can later be compared with workouts.

- **Food tab:** one day at a time, with the total calories, protein, carbs and fat. Tapping an entry changes or removes it.
- **Scanning:** the phone's camera, or typing the digits. The reader (`zxing-wasm`) is served by the app, because iPhones have none in the browser. The camera needs https or localhost.
- **Lookup:** saved foods first, then Open Food Facts, whose answer is saved. Products it doesn't know are entered once from the label. Values can be corrected, which also changes past days.
- **Amounts:** nutrition is per 100 g or 100 ml. The amount starts at what was logged last time, else the serving size.
- **Days:** an entry belongs to the calendar day on the phone, stored as a date, not a UTC time.
- **Retries:** the phone picks each entry's id, so saving twice can't add it twice.

## Later

- A summary comparing food with workouts, with advice on what to change. It needs a daily goal and body weight.
- Foods without a barcode, recent foods, and meals.
