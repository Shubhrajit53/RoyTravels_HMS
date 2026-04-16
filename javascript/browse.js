// Remove the DOMContentLoaded wrapper so the HTML can see these functions!

const slider1 = document.getElementById("slider-1");
const slider2 = document.getElementById("slider-2");
const numMin = document.querySelector('input[name="min_price"]');
const numMax = document.querySelector('input[name="max_price"]');
const track = document.querySelector(".slider-track");

// Only run the logic if we are actually on the browse page
if (slider1 && slider2) {
    let minGap = 500; 
    const sliderMinValue = parseInt(slider1.min);
    const sliderMaxValue = parseInt(slider1.max);

    function slideOne() {
        if (parseInt(slider2.value) - parseInt(slider1.value) <= minGap) {
            slider1.value = parseInt(slider2.value) - minGap;
        }
        numMin.value = slider1.value;
        fillColor();
        
        // YOUR ORIGINAL FIX: Brings the active circle to the front!
        slider1.style.zIndex = "3";
        slider2.style.zIndex = "2";
    }

    function slideTwo() {
        if (parseInt(slider2.value) - parseInt(slider1.value) <= minGap) {
            slider2.value = parseInt(slider1.value) + minGap;
        }
        numMax.value = slider2.value;
        fillColor();
        
        // YOUR ORIGINAL FIX: Brings the active circle to the front!
        slider2.style.zIndex = "3";
        slider1.style.zIndex = "2";
    }

    function inputOne() {
        let val = parseInt(numMin.value);
        if(val > parseInt(slider2.value) - minGap) {
            numMin.value = parseInt(slider2.value) - minGap;
        }
        if(val < sliderMinValue) {
            numMin.value = sliderMinValue;
        }
        slider1.value = numMin.value;
        fillColor();
    }

    function inputTwo() {
        let val = parseInt(numMax.value);
        if(val < parseInt(slider1.value) + minGap) {
            numMax.value = parseInt(slider1.value) + minGap;
        }
        if(val > sliderMaxValue) {
            numMax.value = sliderMaxValue;
        }
        slider2.value = numMax.value;
        fillColor();
    }

    function fillColor() {
        let val1 = parseInt(slider1.value);
        let val2 = parseInt(slider2.value);
        
        let percent1 = ((val1 - sliderMinValue) / (sliderMaxValue - sliderMinValue)) * 100;
        let percent2 = ((val2 - sliderMinValue) / (sliderMaxValue - sliderMinValue)) * 100;
        
        track.style.background = `linear-gradient(to right, #e5e7eb ${percent1}%, #3b82f6 ${percent1}%, #3b82f6 ${percent2}%, #e5e7eb ${percent2}%)`;
    }

    // Attach the event listeners dynamically just in case
    slider1.addEventListener("input", slideOne);
    slider2.addEventListener("input", slideTwo);
    numMin.addEventListener("input", inputOne);
    numMax.addEventListener("input", inputTwo);

    // Run once immediately to paint the blue track on page load
    fillColor();
}