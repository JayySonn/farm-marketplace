package com.nongsan.controller.web;

import com.nongsan.entity.DanhGia;
import com.nongsan.entity.NongSan;
import com.nongsan.repository.NongSanRepository;
import com.nongsan.service.ProductService;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.data.domain.Page;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.RequestParam;

import java.util.List;
import java.util.Optional;

@Controller
public class ProductController {

    @Autowired
    private ProductService productService;

    @Autowired
    private NongSanRepository nongSanRepository;

    @GetMapping({"/chi-tiet/{id}"})
    public String productDetailById(@PathVariable("id") Integer id, Model model) {
        return renderProductDetail(id, null, model);
    }

    @GetMapping({"/chi_tiet.php"})
    public String productDetailLegacy(
            @RequestParam(value = "id", required = false) Integer id,
            @RequestParam(value = "ten", required = false) String ten,
            Model model
    ) {
        return renderProductDetail(id, ten, model);
    }

    private String renderProductDetail(Integer id, String ten, Model model) {
        Optional<NongSan> productOpt = Optional.empty();

        if (id != null) {
            productOpt = productService.getProductById(id);
        } else if (ten != null && !ten.trim().isEmpty()) {
            Page<NongSan> page = productService.getFilteredProducts(ten.trim(), null, null, null, 0, 1);
            if (page.hasContent()) {
                productOpt = Optional.of(page.getContent().get(0));
            }
        }

        if (productOpt.isEmpty()) {
            return "redirect:/";
        }

        NongSan product = productOpt.get();
        List<DanhGia> reviews = productService.getReviewsByProduct(product.getMaNS());
        Double averageRating = productService.getAverageRating(product.getMaNS());
        long reviewCount = productService.getReviewCount(product.getMaNS());

        model.addAttribute("product", product);
        model.addAttribute("reviews", reviews);
        model.addAttribute("averageRating", averageRating);
        model.addAttribute("reviewCount", reviewCount);

        return "product/chi-tiet";
    }
}
