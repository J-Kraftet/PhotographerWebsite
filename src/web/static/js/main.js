document.addEventListener("DOMContentLoaded", () => {

    const form = document.getElementById("registration-form");
    const errorDiv = document.getElementById("error-message");
    const normalFont = document.getElementById("normal-font");
    const mediumlFont = document.getElementById("medium-font");
    const biglFont = document.getElementById("big-font");
    const generateTraingPlanButton = document.getElementById("generate-training-plan")
    const findGymButton = document.getElementById("find-gym")

    function changeFontSizes(pixels) {
        const textElements = document.querySelectorAll("p, h1, h2, h3, h4, a, td, th, label, button, input");

        for (let element of textElements) {
            if (!element.dataset.originalSize) {
                element.dataset.originalSize = parseFloat(window.getComputedStyle(element).fontSize);
            }

            const baseSize = parseFloat(element.dataset.originalSize);

            if (pixels === 0) {
                element.style.fontSize = "";
            } else {
                element.style.fontSize = (baseSize + pixels) + "px";
            }
        }

        if (checkStorageAvaiable()) {
            localStorage.setItem("userFontSize", pixels)
        }
    }

    if (normalFont && mediumlFont && biglFont) {
        normalFont.addEventListener("click", function() {
            changeFontSizes(0);
        });
        mediumlFont.addEventListener("click", function() {
            changeFontSizes(8);
        });
        biglFont.addEventListener("click", function() {
            changeFontSizes(12);

        });

        if (checkStorageAvaiable()) {
            const savedSize = localStorage.getItem("userFontSize")

            if (savedSize) {
                changeFontSizes(parseInt(savedSize, 10));
            }
        }
    }

    if (generateTraingPlanButton) {
        generateTraingPlanButton.addEventListener("click", function () {
            if (document.getElementById("generating-traing-plan-section")) {
                const trainingPlanSection = document.getElementById("generating-traing-plan-section");
                document.querySelector("main").removeChild(trainingPlanSection);
            }
            const trainingPlanSection = document.createElement("section");
            trainingPlanSection.classList.add("design");
            trainingPlanSection.id = "generating-traing-plan-section";
            const trainingPlanSectionParagraph = document.createElement("p"); // BŁĄDD
                        
            trainingPlanSectionParagraph.textContent = "Wygenerowano twój plan treningowy: 2 razy tygodniowo upper body day, 2 razy tygodniowo lower body day";
            trainingPlanSection.appendChild(trainingPlanSectionParagraph);
            

            document.querySelector("main").appendChild(trainingPlanSection);
        });
    }




    if (form) {
        form.addEventListener("submit", function(event) {
            errorDiv.textContent = "";

            const password = document.getElementById("password").value;
            const repeatPassword = document.getElementById("repeat-password").value;

            if (password !== repeatPassword) {
                event.preventDefault();
                errorDiv.textContent = "Błąd: wpisane hasła są różne";

            return;
            }
        });
    }
    
    

    if (typeof $ !== "undefined" && $.fn.tooltip) {
        $(document).tooltip({
            show: { effect: "fadeIn", duration: 200 },
            hide: { effect: "fadeOut", duration: 200 }
        });
    }

    function checkStorageAvaiable() {
        try {
            const testKey = "__test__";
            localStorage.setItem(testKey, testKey);
            localStorage.removeItem(testKey);
            return true;
        } catch (e) {
            return false;
        }
    }

   
    let savedConsent;
    if (checkStorageAvaiable()) {
        savedConsent = localStorage.getItem("cookiesConsent")
    } else {
        savedConsent = null;
    }

    function showcookiesConsent(consentType) {
        const container = document.getElementById("cookies-consent-container");
        if (!container) return;

        container.textContent = "";

        const infoParagraph = document.createElement("p");
        infoParagraph.id = "status-zgody-info";
        infoParagraph.classList.add("design");        
        infoParagraph.style.padding = "12px";

        infoParagraph.textContent = `Zapamiętana zgoda na cookies: ${consentType == "all" ? "wszystkie pliki cookies" : "tylko wymagane"}`;

        container.appendChild(infoParagraph);
    }

    if (savedConsent) {
        showcookiesConsent(savedConsent);
    } else if (typeof $ !== "undefined" && $.fn.dialog) {
        $("#cookies-dialog").dialog({
            autoOpen: true,
            modal: true,
            resizable: false,
            draggable: false,
            width: Math.min(400, window.innerWidth * 0.9),
            buttons: {
                "Zgoda na wszystkie": function () {
                    if (checkStorageAvaiable()) {
                        localStorage.setItem("cookiesConsent", "all");
                        document.cookie = "slepy=true; max-age=" + (60 * 60 * 24 * 30) + "; path=/";
                    }

                    showcookiesConsent("all");
                    $(this).dialog("close");
                },

                "Tylko wymagane": function () {
                    if (checkStorageAvaiable()) {
                        localStorage.setItem("cookiesConsent", "required");
                    }

                    showcookiesConsent("required");
                    $(this).dialog("close");
                }
            }
        });
    }

    if (typeof $ !== "undefined" && $.fn.magnificPopup) {
        $(".enlarged-gallery").magnificPopup({
            delegate: "tbody td a",
            type: "image",
            gallery: {
                enabled: true,
                tPrev: "Wcześniejszy obrazek",
                tNext: "Następny obrazek"
            },
            image: {
                titleSrc: function (item) {
                    return item.el.find("img").attr("alt")
                }
            },
            zoom: {
                enabled: true,
                duration: 267
            }
        });

    }

    function geoFindGym() {
        const status = document.getElementById("status");

        const mapLink = document.getElementById("map-link");

        // const functionalSection = document.getElementById("functional-items");

        // if (functionalSection == null)


        mapLink.href = "";
        mapLink.textContent = "";

        function success(position) {
            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;

            // mapLink.classList.add("external-hyperlink");
            status.textContent = "";
            mapLink.href =
                `https://www.google.com/maps/search/silownie/@${latitude},${longitude},14z`;
            mapLink.textContent = "Kliknij mnie, aby wyświetlić najbliższe siłownie"

        }

        function error() {
            status.textContent = "Nie udało się ciebie zlokalizować"
        }

        if (!navigator.geolocation) {
            status.textContent = "Geolokalizacja nie jest wspierana przez twoją przeglądarkę"
        } else {
            status.textContent = "Trwa lokalizowanie";
            navigator.geolocation.getCurrentPosition(success, error)
        }
    }

    if (findGymButton) {
        findGymButton.addEventListener("click", geoFindGym);
    }

});