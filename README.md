## Installation

1.

```
git clone
composer install
composer update
cp .env.example .env
npm install
```

2.
Set APP_URL in .env

3.
`npm run dev`
or
`npm run build`

## Notes

- Calculator logic in app/Models/Calc.php
- calc.blade has been left open to both GET and POST for debugging
- CSS uses nesting for speed, modifications would likely be required for any public release in the near future
- I fear I've made a basic mistake in my understanding of conversions to cubic meters and therefore litres. The results appear too large to be useful, so I've hidden them for now.
- Calculation object is visible in the js console, for review purposes
- Project not yet cleansed of all surplus Lavarel 'fluff'

## Additional ideas, time restricted

- Styling is as per the brief, but wide of any interaction and branding ambitions, unfortunately too much time was spent on the (potentially over-engineered) logic on this occasion.
- Having results slide in, over the calculator, would make sense, with an invitation to 'calculate again' since most will only need one calculation.
- This would allow for a stronger call to action, I've included an 'add to cart' button, but it's a bit dull.
- I'd like to display waste figures, and offer a contingency (variable), fully informing any decision.