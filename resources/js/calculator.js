const form = document.querySelector('form');
const results = document.querySelector('div ul');

async function sendData(data) {

    const formData = new FormData(form);

    try{
        const response = await fetch('/calc', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: formData
        });

        let data = await response.json();
        let data_set = data.recommendations.by_waste;
        // console.log(data);
        // console.log(data_set);

        form.classList.toggle('loading');
        form.classList.add('calculated');

        let cubic_meters = data.weight_required * 10000;
        let cost = data_set.cost / 100;

        results.querySelector('[data-name=cubic_meters] span em').innerHTML = cubic_meters;
        results.querySelector('[data-name=litres] span em').innerHTML = cubic_meters * 1000;
        results.querySelector('[data-name=packs] span em').innerHTML = data_set.packs_description;
        results.querySelector('[data-name=cost] span em').innerHTML = cost;

    } catch (e) {
        console.error(e)
    }

}

form.addEventListener('submit', (e) => {
    e.preventDefault();
    form.classList.toggle('loading');
    sendData();
});